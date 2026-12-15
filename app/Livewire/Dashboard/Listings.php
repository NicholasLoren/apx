<?php

namespace App\Livewire\Dashboard;

use App\Enums\ListingStatus;
use App\Enums\Scope;
use App\Livewire\Concerns\WithDataTable;
use App\Models\District;
use App\Models\Listing;
use App\Models\ListingType;
use App\Models\Mineral;
use App\Support\Auditor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Listings (FR-41): a lister's own, or every listing for staff with an all-scope grant. */
class Listings extends Component
{
    use WithDataTable;

    #[Url(except: 'all')]
    public string $status = 'all';

    /** @var list<string> listing type slugs */
    #[Url(as: 'type', except: [])]
    public array $types = [];

    /** @var list<string> mineral slugs */
    #[Url(as: 'mineral', except: [])]
    public array $minerals = [];

    /** @var list<string> district ids */
    #[Url(as: 'district', except: [])]
    public array $districts = [];

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->grant('listings.browse'), 403);
    }

    protected function sortable(): array
    {
        return ['title', 'updated_at', 'status', 'price_minor'];
    }

    public function updated(string $property): void
    {
        if (in_array(strtok($property, '.'), ['status', 'types', 'minerals', 'districts'], true)) {
            $this->filtersChanged();
        }
    }

    public function clearFilters(): void
    {
        [$this->search, $this->types, $this->minerals, $this->districts] = ['', [], [], []];
        $this->filtersChanged();
    }

    public function trash(int $id, Auditor $auditor): void
    {
        $listing = Listing::findOrFail($id);
        abort_unless(auth()->user()->mayOn('listings.delete', $listing, 'owner_id'), 403);
        $listing->delete();
        $auditor->record('listing.trashed', $listing, ['title' => $listing->title]);
        $this->selected = array_values(array_diff($this->selectedIds(), [$id]));
        $this->notice = "\"{$listing->title}\" moved to the trash. Restore it from Trash within 30 days.";
    }

    /** Move the selected listings the user may delete to the trash. */
    public function trashSelected(Auditor $auditor): void
    {
        $user = auth()->user();
        abort_unless($user->grant('listings.delete'), 403);

        $moved = 0;
        foreach (Listing::whereKey($this->selectedIds())->get() as $listing) {
            if ($user->mayOn('listings.delete', $listing, 'owner_id')) {
                $listing->delete();
                $auditor->record('listing.trashed', $listing, ['title' => $listing->title]);
                $moved++;
            }
        }
        $skipped = count($this->selectedIds()) - $moved;
        $this->selected = [];
        $this->notice = ($moved === 1 ? '1 listing' : "{$moved} listings").' moved to the trash.'
            .($skipped ? " {$skipped} you may not delete stayed where they were." : '').' Restore from Trash within 30 days.';
    }

    /** CSV of the selected rows, or of every row that matches when nothing is selected. */
    public function export()
    {
        abort_unless(auth()->user()->grant('listings.export'), 403);

        $query = $this->query()->with('type', 'district', 'owner')
            ->when($this->selectedIds(), fn ($q, $ids) => $q->whereKey($ids));

        return $this->csv($query, 'listings', [
            'ID' => fn ($l) => 'L-'.$l->id,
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

    /** Rows the user may see, with the search applied. */
    private function base(): Builder
    {
        $term = $this->term();

        return Listing::query()
            ->when($this->own(), fn ($q) => $q->where('owner_id', auth()->id()))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$term}%")
                ->orWhere('id', (int) preg_replace('/^L-/i', '', $term))));
    }

    /** The base with every filter applied except the one named, for facet counts. */
    private function filtered(?string $except = null): Builder
    {
        return $this->base()
            ->when($except !== 'status' && ListingStatus::tryFrom($this->status), fn ($q) => $q->where('status', $this->status))
            ->when($except !== 'types' && $this->types, fn ($q) => $q->whereHas('type', fn ($t) => $t->whereIn('slug', $this->types)))
            ->when($except !== 'minerals' && $this->minerals, fn ($q) => $q->whereHas('minerals', fn ($m) => $m->whereIn('minerals.slug', $this->minerals)))
            ->when($except !== 'districts' && $this->districts, fn ($q) => $q->whereIn('district_id', array_map('intval', $this->districts)));
    }

    private function query(): Builder
    {
        return $this->filtered();
    }

    public function render()
    {
        $user = auth()->user();
        $types = ListingType::orderBy('sort')->get(['id', 'slug', 'name']);
        $this->types = $this->allowed($this->types, $types->pluck('slug')->all());

        $typeCounts = $this->facet($this->filtered('types'), 'listing_type_id');
        $districtCounts = $this->facet($this->filtered('districts'), 'district_id');
        $mineralCounts = DB::table('listing_mineral')->whereIn('listing_id', $this->filtered('minerals')->select('listings.id'))
            ->selectRaw('mineral_id, count(*) as n')->groupBy('mineral_id')->pluck('n', 'mineral_id');
        $mineralList = Mineral::whereIn('id', $mineralCounts->keys())->orWhereIn('slug', $this->minerals)->orderBy('sort')->get(['id', 'slug', 'name']);
        $districtList = District::whereIn('id', array_merge(array_keys($districtCounts), array_map('intval', $this->districts)))->orderBy('name')->get(['id', 'name']);

        $statusCounts = $this->facet($this->filtered('status'), 'status');

        return view('livewire.dashboard.listings', [
            'own' => $this->own(),
            'rows' => $this->applySort($this->query()->with('type', 'district', 'owner', 'media')->withCount(['inquiries' => fn ($q) => $q->whereNotNull('verified_at')]), 'updated_at')
                ->paginate($this->perPage),
            'tabs' => ['all' => 'All'] + collect(ListingStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all(),
            'counts' => ['all' => array_sum($statusCounts)] + $statusCounts,
            'facets' => [
                'types' => $types->map(fn ($t) => [$t->slug, $t->name, $typeCounts[(string) $t->id] ?? 0]),
                'minerals' => $mineralList->map(fn ($m) => [$m->slug, $m->name, (int) ($mineralCounts[$m->id] ?? 0)]),
                'districts' => $districtList->map(fn ($d) => [(string) $d->id, $d->name, $districtCounts[(string) $d->id] ?? 0]),
            ],
            'trashed' => $user->grant('listings.restore')
                ? Listing::onlyTrashed()->when($user->grant('listings.restore') === Scope::Own, fn ($q) => $q->where('owner_id', $user->id))->count()
                : null,
            'canCreate' => $user->can('listings.create'),
            'canExport' => (bool) $user->grant('listings.export'),
            'canDelete' => (bool) $user->grant('listings.delete'),
        ]);
    }
}
