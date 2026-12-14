<?php

namespace App\Livewire\Marketplace;

use App\Enums\ListingIntent;
use App\Models\District;
use App\Models\Listing;
use App\Models\ListingType;
use App\Models\Mineral;
use App\Support\HomeContent;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Marketplace browse (FR-45): keyword, type, intent, mineral, district and
 * has-report / has-video filters. They compose (AND) and live in the URL.
 * Approved listings only (FR-43). Shows the sample listings until the first
 * real one is published.
 */
class Browse extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $type = '';

    #[Url(except: '')]
    public string $intent = '';

    #[Url(except: '')]
    public string $mineral = '';

    #[Url(except: '')]
    public string $district = '';

    #[Url(except: '')]
    public string $has = '';

    public function updated(string $property): void
    {
        $this->resetPage();
    }

    public function clear(): void
    {
        $this->reset('q', 'type', 'intent', 'mineral', 'district', 'has');
        $this->resetPage();
    }

    private function query(): Builder
    {
        $q = trim(mb_substr($this->q, 0, 80));

        return Listing::published()
            ->with('type', 'district', 'media')
            ->when($q !== '', fn ($b) => $b->where(fn ($w) => $w->where('title', 'like', "%{$q}%")->orWhere('body', 'like', "%{$q}%")))
            ->when($this->type !== '', fn ($b) => $b->whereHas('type', fn ($t) => $t->where('slug', $this->type)))
            ->when(ListingIntent::tryFrom($this->intent), fn ($b, $i) => $b->whereHas('intentRows', fn ($r) => $r->where('intent', $i->value)))
            ->when($this->mineral !== '', fn ($b) => $b->whereHas('minerals', fn ($m) => $m->where('slug', $this->mineral)))
            ->when($this->district !== '', fn ($b) => $b->whereHas('district', fn ($d) => $d->where('slug', $this->district)))
            ->when($this->has === 'report', fn ($b) => $b->whereHas('media', fn ($m) => $m->where('collection_name', 'documents')))
            ->when($this->has === 'video', fn ($b) => $b->whereHas('media', fn ($m) => $m->where('collection_name', 'video')))
            ->latest('published_at');
    }

    public function render()
    {
        $live = Listing::published()->exists();
        $filtered = collect(['q', 'type', 'intent', 'mineral', 'district', 'has'])->contains(fn ($f) => $this->{$f} !== '');

        return view('livewire.marketplace.browse', [
            'live' => $live,
            'filtered' => $filtered,
            'rows' => $live ? $this->query()->paginate(24) : null,
            'samples' => $live ? [] : HomeContent::listings(),
            'types' => ListingType::orderBy('sort')->pluck('name', 'slug'),
            'intents' => collect(ListingIntent::cases())->mapWithKeys(fn ($i) => [$i->value => $i->label()]),
            'minerals' => Mineral::orderBy('name')->pluck('name', 'slug'),
            'districts' => $live
                ? District::whereIn('id', Listing::published()->whereNotNull('district_id')->select('district_id'))->orderBy('name')->pluck('name', 'slug')
                : collect(),
        ]);
    }
}
