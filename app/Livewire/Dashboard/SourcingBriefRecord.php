<?php

namespace App\Livewire\Dashboard;

use App\Models\Profile;
use App\Models\SourcingBrief;
use App\Models\SourcingCandidate;
use App\Support\Work\SourcingBriefs as Briefs;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** One sourcing brief and its shortlist (FR-101). */
class SourcingBriefRecord extends Component
{
    #[Locked]
    public int $briefId;

    public string $title = '';

    public string $brief = '';

    public string $find = '';

    public string $note = '';

    /** @var array<int, string> the client's comment per candidate */
    public array $comment = [];

    public function mount(SourcingBrief $brief, Briefs $briefs): void
    {
        $brief = SourcingBrief::findOrFail($brief->id);
        abort_unless($briefs->canSee(auth()->user(), $brief), 403);
        $this->briefId = $brief->id;
        $this->title = $brief->title;
        $this->brief = $brief->brief;
    }

    public function save(Briefs $briefs): void
    {
        $this->resetErrorBag();
        $briefs->update(auth()->user(), $this->record(), $this->title, $this->brief);
        $this->dispatch('toast', message: __('Brief saved.'));
    }

    public function add(Briefs $briefs, int $profileId): void
    {
        $this->resetErrorBag();
        $briefs->addCandidate(auth()->user(), $this->record(), Profile::findOrFail($profileId), $this->note);
        $this->reset('find', 'note');
    }

    public function remove(Briefs $briefs, int $id): void
    {
        $this->resetErrorBag();
        $briefs->removeCandidate(auth()->user(), $this->candidate($id));
    }

    public function share(Briefs $briefs): void
    {
        $this->resetErrorBag();
        $briefs->share(auth()->user(), $this->record());
        $this->dispatch('toast', message: __('Shared with the client. They get an email.'));
    }

    public function decide(Briefs $briefs, int $id, bool $accept): void
    {
        $this->resetErrorBag();
        $briefs->decide(auth()->user(), $this->candidate($id), $accept, $this->comment[$id] ?? '');
        $this->dispatch('toast', message: $accept ? __('Accepted. You can hire them now.') : __('Noted. The team sees your comment.'));
    }

    public function hire(Briefs $briefs, int $id)
    {
        $this->resetErrorBag();
        $order = $briefs->hire(auth()->user(), $this->candidate($id));

        return $this->redirectRoute('dashboard.service-orders.show', $order, navigate: true);
    }

    public function close(Briefs $briefs): void
    {
        $this->resetErrorBag();
        $briefs->close(auth()->user(), $this->record());
        $this->dispatch('toast', message: __('Brief closed.'));
    }

    public function render(Briefs $briefs)
    {
        $b = SourcingBrief::with('client:id,name,email', 'candidates.profile.districts', 'candidates.order:id,reference,status')->findOrFail($this->briefId);
        $team = $briefs->isTeam(auth()->user());
        $on = $b->candidates->pluck('profile_id')->all();

        return view('livewire.dashboard.sourcing-brief-record', [
            'b' => $b, 'team' => $team,
            'matches' => $team && mb_strlen(trim($this->find)) >= 2
                ? Profile::published()->whereNotIn('id', $on)->where(fn ($q) => $q->where('name', 'like', '%'.trim($this->find).'%')->orWhere('headline', 'like', '%'.trim($this->find).'%'))->limit(8)->get(['id', 'name', 'headline', 'kind'])
                : collect(),
        ]);
    }

    private function record(): SourcingBrief
    {
        return SourcingBrief::findOrFail($this->briefId);
    }

    private function candidate(int $id): SourcingCandidate
    {
        return SourcingCandidate::where('sourcing_brief_id', $this->briefId)->findOrFail($id);
    }
}
