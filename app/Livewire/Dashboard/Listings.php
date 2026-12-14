<?php

namespace App\Livewire\Dashboard;

use App\Enums\ListingStatus;
use App\Enums\Scope;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Listing;
use App\Support\Auditor;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Listings (FR-41): a lister's own, or every listing for staff with an all-scope grant. */
class Listings extends Component
{
    use WithDataTable;

    #[Url(except: 'all')]
    public string $status = 'all';

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->grant('listings.browse'), 403);
    }

    protected function sortable(): array
    {
        return ['title', 'updated_at', 'status'];
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function trash(int $id, Auditor $auditor): void
    {
        $listing = Listing::findOrFail($id);
        abort_unless(auth()->user()->mayOn('listings.delete', $listing, 'owner_id'), 403);
        $listing->delete();
        $auditor->record('listing.trashed', $listing, ['title' => $listing->title]);
        $this->notice = "\"{$listing->title}\" moved to the trash. Restore it from Trash within 30 days.";
    }

    public function export()
    {
        abort_unless(auth()->user()->grant('listings.export'), 403);

        return $this->csv($this->query(), 'listings', [
            'ID' => fn ($l) => $l->id,
            'Title' => fn ($l) => $l->title,
            'Type' => fn ($l) => $l->type?->name,
            'District' => fn ($l) => $l->district?->name,
            'Price' => fn ($l) => $l->priceLabel(),
            'Status' => fn ($l) => $l->status->label(),
            'Owner' => fn ($l) => $l->owner?->email,
            'Updated' => fn ($l) => $l->updated_at->toDateTimeString(),
        ]);
    }

    private function own(): bool
    {
        return auth()->user()->grant('listings.browse') === Scope::Own;
    }

    private function query(): Builder
    {
        $term = $this->term();

        return Listing::query()->with('type', 'district', 'owner', 'media')
            ->when($this->own(), fn ($q) => $q->where('owner_id', auth()->id()))
            ->when($term !== '', fn ($q) => $q->where('title', 'like', "%{$term}%"))
            ->when(ListingStatus::tryFrom($this->status), fn ($q, $s) => $q->where('status', $s->value));
    }

    public function render()
    {
        $base = Listing::query()->when($this->own(), fn ($q) => $q->where('owner_id', auth()->id()));
        $counts = (clone $base)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('livewire.dashboard.listings', [
            'own' => $this->own(),
            'rows' => $this->applySort($this->query(), 'updated_at')->paginate($this->perPage),
            'tabs' => ['all' => 'All'] + collect(ListingStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all(),
            'counts' => ['all' => $counts->sum()] + $counts->all(),
            'canCreate' => auth()->user()->can('listings.create'),
            'canExport' => (bool) auth()->user()->grant('listings.export'),
        ]);
    }
}
