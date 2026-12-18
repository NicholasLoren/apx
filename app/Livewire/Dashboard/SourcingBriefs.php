<?php

namespace App\Livewire\Dashboard;

use App\Models\SourcingBrief;
use App\Support\Work\SourcingBriefs as Briefs;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Dashboard → Sourcing briefs (FR-101). The team sees and writes every brief; a client sees those shared with them. */
class SourcingBriefs extends Component
{
    #[Url(except: 'open')]
    public string $show = 'open';

    public string $clientEmail = '';

    public string $title = '';

    public string $brief = '';

    public function mount(Briefs $briefs): void
    {
        $me = auth()->user();
        abort_unless($briefs->isTeam($me) || SourcingBrief::where('client_id', $me->id)->whereNotNull('shared_at')->exists(), 403);
    }

    public function create(Briefs $briefs)
    {
        $b = $briefs->create(auth()->user(), $this->clientEmail, $this->title, $this->brief);

        return $this->redirectRoute('dashboard.sourcing.show', $b, navigate: true);
    }

    public function render(Briefs $briefs)
    {
        $me = auth()->user();
        $team = $briefs->isTeam($me);

        return view('livewire.dashboard.sourcing-briefs', [
            'team' => $team,
            'rows' => SourcingBrief::query()->when(! $team, fn ($q) => $q->where('client_id', $me->id)->whereNotNull('shared_at'))
                ->when($this->show === 'open', fn ($q) => $q->where('status', '!=', 'closed'), fn ($q) => $q->where('status', 'closed'))
                ->with('client:id,name')->withCount('candidates')->latest('updated_at')->limit(200)->get(),
        ]);
    }
}
