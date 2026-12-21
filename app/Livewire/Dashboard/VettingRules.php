<?php

namespace App\Livewire\Dashboard;

use App\Enums\Permission;
use App\Models\ListingType;
use App\Models\MineralGroup;
use App\Support\Lists\Lists;
use App\Support\Marketplace\Vetting;
use Livewire\Component;

/** Settings → Listing checks (FR-46): which checks each listing type and mineral group needs. */
class VettingRules extends Component
{
    /** @var array<string, list<string>> */
    public array $types = [];

    /** @var array<string, list<string>> */
    public array $groups = [];

    /** FR-49: documents each listing type needs. @var array<string, list<string>> */
    public array $documents = [];

    public function mount(): void
    {
        abort_unless(auth()->user()->can(Permission::SettingsLists->value), 403);
        $this->types = ListingType::orderBy('sort')->get()->mapWithKeys(fn ($t) => [$t->slug => $t->required_checks ?? []])->all();
        $this->documents = ListingType::orderBy('sort')->get()->mapWithKeys(fn ($t) => [$t->slug => $t->required_documents ?? []])->all();
        $this->groups = MineralGroup::orderBy('sort')->get()->mapWithKeys(fn ($g) => [$g->slug => $g->required_checks ?? []])->all();
    }

    public function save(Vetting $vetting): void
    {
        $vetting->saveRules(auth()->user(), $this->types, $this->groups, $this->documents);
        $this->dispatch('toast', message: __('Saved. Listings show these checks as needed from now on.'));
    }

    public function render()
    {
        return view('livewire.dashboard.vetting-rules', [
            'typeNames' => ListingType::orderBy('sort')->pluck('name', 'slug')->all(),
            'documentKinds' => Lists::names('document-kinds'),
            'groupNames' => MineralGroup::orderBy('sort')->pluck('name', 'slug')->all(),
        ]);
    }
}
