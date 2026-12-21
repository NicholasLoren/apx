<?php

namespace App\Livewire\Dashboard;

use App\Enums\Scope;
use App\Livewire\Concerns\ShowsRecord;
use App\Livewire\Concerns\WorksOnConsultations;
use App\Models\Consultation;
use App\Models\User;
use App\Support\Auditor;
use App\Support\Work\ServiceOrders;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** A consultation's page (FR-61): the request, the client, the team's work on it, activity. */
class ConsultationRecord extends Component
{
    use ShowsRecord;
    use WorksOnConsultations;

    #[Locked]
    public int $consultationId;

    public string $orderType = 'custom';

    public string $orderTitle = '';

    public string $orderRequirements = '';

    public function mount(Consultation $consultation): void
    {
        abort_unless(auth()->user()->mayOn('consultations.view', $consultation), 403);
        $this->consultationId = $consultation->id;
        $this->fillForm($consultation);
        $this->orderTitle = Str::limit($consultation->serviceLabel(), 160, '');
        $this->orderRequirements = (string) $consultation->details;
    }

    /** FR-62: turn the consultation into a service order for its client. */
    public function convert(ServiceOrders $orders)
    {
        $order = $orders->convert(auth()->user(), Consultation::findOrFail($this->consultationId), ['type' => $this->orderType, 'title' => $this->orderTitle, 'requirements' => $this->orderRequirements]);
        session()->flash('toast', "Order {$order->reference} opened. The client has been told.");

        return $this->redirectRoute('dashboard.service-orders.show', $order, navigate: true);
    }

    public function save(Auditor $auditor): void
    {
        $c = $this->consultation($this->consultationId, 'consultations.update');
        abort_unless(auth()->user()->isTeamMember(), 403);
        $this->saveForm($c, $auditor);
        $this->fillForm($c->fresh());
        $this->toast(__('Consultation #:id saved.', ['id' => $c->id]));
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
        $c = Consultation::with('serviceOrder:id,reference,status', 'assignee:id,name', 'user:id,name,email', 'district:id,name')->findOrFail($this->consultationId);
        abort_unless($me->mayOn('consultations.view', $c), 403);
        $team = $me->isTeamMember() && $me->grant('consultations.browse') === Scope::All;

        $tabs = ['overview' => __('Overview')] + ($me->can('audit.browse') ? ['activity' => __('Activity')] : []);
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
