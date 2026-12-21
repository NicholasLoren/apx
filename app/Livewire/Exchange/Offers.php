<?php

namespace App\Livewire\Exchange;

use App\Enums\ListingStatus;
use App\Enums\OrderStatus;
use App\Models\District;
use App\Models\Listing;
use App\Models\Mineral;
use App\Models\Order;
use App\Support\Exchange\Reputation;
use App\Support\HomeContent;
use App\Support\Lists\Lists;
use App\Support\Strings\Translatable;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The exchange's Buy view (brief §3A): live offers taking orders, as a table to
 * compare sellers, with their record, price against the reference price,
 * quantity and limits, and payment methods. Filters live in the URL (FR-45).
 */
class Offers extends Component
{
    use WithPagination;

    #[Translatable]
    public const CATEGORIES = ['all' => 'All', 'ore' => 'Minerals', 'tailings' => 'Tailings', 'equipment' => 'Equipment'];

    #[Translatable]
    public const SORTS = ['newest' => 'Newest', 'price' => 'Price, low to high', 'price-desc' => 'Price, high to low', 'rated' => 'Most completed orders'];

    #[Url(except: 'all')]
    public string $category = 'all';

    #[Url(except: '')]
    public string $mineral = '';

    #[Url(except: '')]
    public string $district = '';

    #[Url(except: '')]
    public string $payment = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: 'newest')]
    public string $sort = 'newest';

    public function updated(string $property): void
    {
        $this->resetPage();
    }

    public function clear(): void
    {
        $this->reset('mineral', 'district', 'payment', 'search', 'sort');
        $this->resetPage();
    }

    /** Offers that take orders now (Listing::takesOrders, as a query). */
    public static function live(): Builder
    {
        return Listing::query()->where('status', ListingStatus::Approved->value)->whereNull('paused_at')
            ->whereHas('type', fn ($q) => $q->whereIn('slug', Listing::ORDERABLE))
            ->whereNotNull('payment_methods')->whereNotNull('price_unit')
            ->where(fn ($q) => $q->whereNull('quantity')->orWhere('quantity', '>', 0));
    }

    public function render()
    {
        $category = array_key_exists($this->category, self::CATEGORIES) ? $this->category : 'all';
        $sort = array_key_exists($this->sort, self::SORTS) ? $this->sort : 'newest';

        $offers = self::live()
            ->when($category !== 'all', fn ($q) => $q->whereHas('type', fn ($q) => $q->where('slug', $category)))
            ->when($this->mineral !== '', fn ($q) => $q->whereHas('minerals', fn ($q) => $q->where('slug', $this->mineral)))
            ->when($this->district !== '', fn ($q) => $q->whereHas('district', fn ($q) => $q->where('slug', $this->district)))
            ->when($this->payment !== '', fn ($q) => $q->whereJsonContains('payment_methods', $this->payment))
            ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q->where('title', 'like', '%'.$this->search.'%')->orWhere('body', 'like', '%'.$this->search.'%')))
            ->with('type', 'district', 'minerals', 'owner', 'media')
            ->when($sort === 'newest', fn ($q) => $q->latest('published_at'))
            // Priced offers first; "Offers" last. Prices compare within a currency.
            ->when($sort === 'price', fn ($q) => $q->orderByRaw('price_minor is null')->orderBy('currency')->orderBy('price_minor'))
            ->when($sort === 'price-desc', fn ($q) => $q->orderByRaw('price_minor is null')->orderBy('currency')->orderByDesc('price_minor'))
            ->when($sort === 'rated', fn ($q) => $q->orderByDesc(
                Order::selectRaw('count(*)')->whereColumn('seller_id', 'listings.owner_id')->where('status', OrderStatus::Completed->value)
            )->latest('published_at'))
            ->paginate(20);

        $references = collect(HomeContent::minerals())->keyBy('slug');

        return view('livewire.exchange.offers', [
            'offers' => $offers,
            'category' => $category,
            'sorts' => self::SORTS,
            'records' => $offers->getCollection()->pluck('owner')->filter()->unique('id')->mapWithKeys(fn ($u) => [$u->id => Reputation::for($u)]),
            'references' => $references,
            'minerals' => Mineral::whereHas('listings', fn ($q) => $q->whereIn('listings.id', self::live()->select('listings.id')))->orderBy('sort')->pluck('name', 'slug')->all(),
            'districts' => District::whereIn('id', self::live()->select('district_id'))->orderBy('name')->pluck('name', 'slug')->all(),
            'payments' => Lists::options('payment-methods'),
            'counts' => self::live()->join('listing_types', 'listing_types.id', '=', 'listings.listing_type_id')
                ->selectRaw('listing_types.slug, count(*) as n')->groupBy('listing_types.slug')->pluck('n', 'slug')->all(),
        ]);
    }
}
