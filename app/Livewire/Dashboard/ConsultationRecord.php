<?php

namespace App\Livewire\Dashboard;

use App\Enums\Scope;
use App\Livewire\Concerns\ShowsRecord;
use App\Livewire\Concerns\WorksOnConsultations;
use App\Models\Consultation;
use App\Models\User;
use App\Support\Auditor;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** A consultation's page (FR-61): the request, the client, the team's work on it, activity. */
class ConsultationRecord extends Component
{
    use ShowsRecord;
    use WorksOnConsultations;

    #[Locked]
    public int $consultationId;

    public function mount(Consultation $consultation): void
    {
        abort_unless(auth()->user()->mayOn('consultations.view', $consultation), 403);
        $this->consultationId = $consultation->id;
        $this->fillForm($consultation);
    }

    public function save(Auditor $auditor): void
    {
        $c = $this->consultation($this->consultationId, 'consultations.update');
        abort_unless(auth()->user()->isTeamMember(), 403);
        $this->saveForm($c, $auditor);
        $this->fillForm($c->fresh());
        $this->toast("Consultation #{$c->id} saved.");
    }

    /** The menu actions change the record: keep the form in step. */
    public function assignToMeHere(Auditor $auditor): void
    {
        $this->assignToMe($this->consultationId, $auditor);
        $this->fillForm(Consultation::find($this->consultationId));
    }

    public function advanceHere(Auditor $auditor): void
    {
        $this->advance($this->consultationId, $auditor);
        $this->fillForm(Consultation::find($this->consultationId));
    }

    public function trash(Auditor $auditor)
    {
        $c = $this->consultation($this->consultationId, 'consultations.delete');
        $c->delete();
        $auditor->record('consultation.trashed', $c);
        session()->flash('toast', "Consultation #{$c->id} moved to the trash. Restore from Trash within 30 days.");

        return $this->redirectRoute('dashboard.consultations', navigate: true);
    }

    public function render()
    {
        $me = auth()->user();
        $c = Consultation::with('assignee:id,name', 'user:id,name,email', 'district:id,name')->findOrFail($this->consultationId);
        abort_unless($me->mayOn('consultations.view', $c), 403);
        $team = $me->isTeamMember() && $me->grant('consultations.browse') === Scope::All;

        $tabs = ['overview' => 'Overview'] + ($me->can('audit.browse') ? ['activity' => 'Activity'] : []);
        $tab = $this->pickTab($tabs);
        $scope = $me->grant('consultations.browse');

        return view('livewire.dashboard.consultation-record', [
            'c' => $c,
            'team' => $team,
            'tabs' => $tabs,
            'near' => $this->neighbours($scope ? Consultation::query()->when($scope === Scope::Own, fn ($q) => $q->where('user_id', $me->id))->latest()->orderByDesc('id') : null, $c->id),
            'activity' => $tab === 'activity' ? $this->activity($c) : collect(),
            'owners' => $team ? User::whereIn('id', $this->teamIds())->orderBy('name')->pluck('name', 'id') : collect(),
            'can' => [
                'update' => $team && $me->mayOn('consultations.update', $c),
                'delete' => $me->mayOn('consultations.delete', $c),
                'client' => $c->user && $me->mayOn('users.view', $c->user, 'id'),
            ],
        ]);
    }
}
