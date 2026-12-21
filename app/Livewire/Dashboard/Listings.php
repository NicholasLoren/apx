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
use App\Support\Marketplace\Listings as MarketplaceListings;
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

    /** Listing open in the quick view. */
    #[Url(as: 'l', except: null)]
    public ?int $viewing = null;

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
        $this->viewing = null;
        $this->toast(__('":title" moved to the trash.', ['title' => $listing->title]), [$listing->id]);
    }

    /** Move the selected listings the user may delete to the trash. */
    public function trashSelected(Auditor $auditor): void
    {
        $user = auth()->user();
        abort_unless($user->grant('listings.delete'), 403);

        $moved = [];
        foreach (Listing::whereKey($this->selectedIds())->get() as $listing) {
            if ($user->mayOn('listings.delete', $listing, 'owner_id')) {
                $listing->delete();
                $auditor->record('listing.trashed', $listing, ['title' => $listing->title]);
                $moved[] = $listing->id;
            }
        }
        $skipped = count($this->selectedIds()) - count($moved);
        $this->selected = [];
        $this->toast((count($moved) === 1 ? __('1 listing') : count($moved).' listings').__(' moved to the trash.')
            .($skipped ? __(' :skipped you may not delete stayed where they were.', ['skipped' => $skipped]) : ''), $moved);
    }

    /** Approve the selected listings that wait for review (moderators; never their own). */
    public function approveSelected(MarketplaceListings $listings): void
    {
        $user = auth()->user();
        abort_unless($user->can('listings.moderate'), 403);

        $done = 0;
        foreach (Listing::whereKey($this->selectedIds())->where('status', ListingStatus::Pending)->where('owner_id', '!=', $user->id)->get() as $listing) {
            $listings->approve($user, $listing);
            $done++;
        }
        $this->selected = [];
        $this->toast($done ? ($done === 1 ? __('1 listing approved and live.') : __(':done listings approved and live.', ['done' => $done])) : __('None of the selected listings are waiting for review by you.'));
    }

    protected function restoreTrashed(array $ids): int
    {
        $n = 0;
        foreach (Listing::onlyTrashed()->whereKey($ids)->get() as $listing) {
            if (auth()->user()->mayOn('listings.delete', $listing, 'owner_id')) {
                $listing->restore();
                app(Auditor::class)->record('listing.restored', $listing, ['title' => $listing->title]);
                $n++;
            }
        }

        return $n;
    }

    protected function matching(): Builder
    {
        return $this->query();
    }

    protected function exportPermission(): string
    {
        return 'listings.export';
    }

    protected function exportName(): string
    {
        return 'listings';
    }

    protected function exportQuery(): Builder
    {
        return $this->applySort($this->query()->with('type', 'district', 'owner')->withCount(['inquiries' => fn ($q) => $q->whereNotNull('verified_at')]), 'updated_at');
    }

    protected function exportColumns(): array
    {
        return array_filter([
            'ref' => ['ID', fn ($l) => 'L-'.$l->id],
            'title' => [__('Title'), fn ($l) => $l->title],
            'type' => [__('Type'), fn ($l) => $l->type?->name],
            'status' => [__('Status'), fn ($l) => $l->status->label()],
            'seller' => $this->own() ? null : [__('Seller'), fn ($l) => $l->owner?->email],
            'price' => [__('Price'), fn ($l) => $l->priceLabel()],
            'district' => [__('District'), fn ($l) => $l->district?->name],
            'enquiries' => [__('Enquiries'), fn ($l) => $l->inquiries_count],
            'updated' => [__('Updated (UTC)'), fn ($l) => $l->updated_at->toDateTimeString()],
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

        $viewed = $this->viewing ? Listing::with('type', 'district', 'owner', 'media', 'minerals')->withCount(['inquiries' => fn ($q) => $q->whereNotNull('verified_at')])->find($this->viewing) : null;

        return view('livewire.dashboard.listings', [
            'own' => $this->own(),
            // The id comes from the URL: only show a listing the user may browse.
            'viewed' => $viewed && ($user->grant('listings.browse') === Scope::All || $viewed->owner_id === $user->id) ? $viewed : null,
            'rows' => $this->applySort($this->query()->with('type', 'district', 'owner', 'media')->withCount(['inquiries' => fn ($q) => $q->whereNotNull('verified_at')]), 'updated_at')
                ->paginate($this->perPage),
            'tabs' => ['all' => __('All')] + collect(ListingStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all(),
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
            'canModerate' => $user->can('listings.moderate'),
        ]);
    }
}
