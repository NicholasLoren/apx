<?php

namespace App\Livewire\Dashboard;

use App\Models\Mineral;
use App\Models\Price;
use App\Models\PriceFeed;
use App\Models\PriceQuote;
use App\Support\Auditor;
use App\Support\Format;
use App\Support\HomeContent;
use App\Support\Lists\Lists;
use App\Support\Prices\PriceFeeds;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Dashboard → Prices (FR-30, FR-31): one price per mineral per day, in US
 * dollars per unit. The latest shows on the site; the 30-day change and the
 * trend line come from the history. prices.browse opens it, prices.create
 * records a price, prices.update corrects or removes an entry.
 *
 * Also here: manual quotes that replace the shown price until they expire
 * (FR-33, prices.override), and reported global demand (FR-32, minerals.update).
 */
class Prices extends Component
{
    use WithPagination;

    #[Url(as: 'mineral', except: '')]
    public string $slug = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    /** The entry being corrected; null while recording a new price. */
    #[Locked]
    public ?int $editing = null;

    /** @var array{amount: string, unit: string, basis: string, recorded_on: string, source: string} */
    public array $form = [];

    /** @var array{amount: string, unit: string, basis: string, reason: string, expires_on: string} */
    public array $quote = [];

    /** @var array{value: string, unit: string, year: string, source: string} */
    public array $demand = [];

    /** The open mineral's automatic feed (FR-34). @var array{source: string, symbol: string, factor: string, unit: string, basis: string, stale_hours: string, active: bool} */
    public array $feed = [];

    public function mount(): void
    {
        $this->authorize('prices.browse');
        if (! Mineral::where('slug', $this->slug)->exists()) {
            $this->slug = (string) Mineral::orderBy('sort')->orderBy('name')->value('slug');
        }
        $this->loadForm();
        $this->loadQuote();
        $this->loadDemand();
        $this->loadFeed();
    }

    public function updatedSlug(): void
    {
        $this->authorize('prices.browse');
        $this->editing = null;
        $this->resetValidation();
        $this->resetPage();
        $this->loadForm();
        $this->loadQuote();
        $this->loadDemand();
        $this->loadFeed();
    }

    public function edit(int $id): void
    {
        $this->authorize('prices.update');
        $price = $this->entry($id);
        $this->editing = $price->id;
        $this->resetValidation();
        $this->form = [
            'amount' => (string) $price->amount,
            'unit' => $price->unit,
            'basis' => (string) $price->basis,
            'recorded_on' => $price->recorded_on->toDateString(),
            'source' => $price->sample ? '' : (string) $price->source,
        ];
    }

    public function cancelEdit(): void
    {
        $this->editing = null;
        $this->resetValidation();
        $this->loadForm();
    }

    public function save(Auditor $auditor): void
    {
        $this->authorize($this->editing ? 'prices.update' : 'prices.create');
        $mineral = $this->mineral();
        $entry = $this->editing ? $this->entry($this->editing) : null;

        $data = $this->validate([
            'form.amount' => ['required', 'numeric', 'gt:0', 'max:1000000000'],
            'form.unit' => ['required', Rule::in(array_keys(Lists::options('units', $entry?->unit)))],
            'form.basis' => ['nullable', 'string', 'max:120'],
            'form.recorded_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:'.today()->toDateString(),
                Rule::unique('prices', 'recorded_on')->where('mineral_id', $mineral->id)->where('sample', false)->ignore($entry?->id)],
            'form.source' => ['nullable', 'string', 'max:255'],
        ], [
            'form.recorded_on.unique' => __('There is a price for this day already. Correct that entry instead.'),
            'form.recorded_on.before_or_equal' => __('The date cannot be in the future.'),
        ], ['form.amount' => 'price', 'form.unit' => 'unit', 'form.basis' => 'basis', 'form.recorded_on' => 'date', 'form.source' => 'source'])['form'];

        $values = [
            'amount' => round((float) $data['amount'], 4),
            'unit' => $data['unit'],
            'basis' => trim((string) $data['basis']) ?: null,
            'recorded_on' => $data['recorded_on'],
            'source' => trim((string) $data['source']) ?: null,
            'sample' => false,
            'updated_by' => auth()->id(),
        ];
        $title = $mineral->name.', '.Format::date(Carbon::parse($data['recorded_on']));

        // A real price replaces a sample price on the same day.
        $mineral->prices()->where('sample', true)->whereDate('recorded_on', $data['recorded_on'])->whereKeyNot($entry?->id ?? 0)->get()->each->delete();

        if ($entry) {
            $before = $entry->only(['amount', 'unit', 'basis', 'recorded_on', 'source', 'sample']);
            $before['recorded_on'] = $entry->recorded_on->toDateString();
            $entry->update($values);
            $changes = collect($entry->getChanges())->only(['amount', 'unit', 'basis', 'recorded_on', 'source', 'sample'])
                ->map(fn ($to, $key) => ['from' => $before[$key] ?? null, 'to' => $key === 'recorded_on' ? $entry->recorded_on->toDateString() : $entry->{$key}])->all();
            if ($changes) {
                $auditor->record('price.corrected', $entry, ['title' => $title, 'changes' => $changes]);
            }
            $message = $changes ? __('Entry corrected.') : __('No changes to save.');
        } else {
            $entry = $mineral->prices()->create($values + ['created_by' => auth()->id()]);
            $auditor->record('price.recorded', $entry, ['title' => $title, 'amount' => $entry->amount, 'unit' => $entry->unit]);
            $message = __('Price recorded for ').$mineral->name.'.';
        }

        $this->editing = null;
        $this->loadForm();
        $this->dispatch('toast', message: $message);
    }

    public function delete(int $id, Auditor $auditor): void
    {
        $this->authorize('prices.update');
        $entry = $this->entry($id);
        $auditor->record('price.removed', null, ['title' => $this->mineral()->name.', '.$entry->recorded_on->apxDate(), 'amount' => $entry->amount, 'unit' => $entry->unit]);
        $entry->delete();
        if ($this->editing === $id) {
            $this->cancelEdit();
        }
        $this->dispatch('toast', message: __('Entry removed.'));
    }

    /** Remove the install-time sample prices of this mineral, once real prices are in. */
    public function removeSamples(Auditor $auditor): void
    {
        $this->authorize('prices.update');
        $mineral = $this->mineral();
        $count = $mineral->prices()->where('sample', true)->count();
        if ($count) {
            $mineral->prices()->where('sample', true)->get()->each->delete();
            $auditor->record('price.samples_removed', $mineral, ['title' => $mineral->name, 'count' => $count]);
        }
        $this->editing = null;
        $this->resetPage();
        $this->loadForm();
        $this->dispatch('toast', message: $count ? __('Removed ').$count.' sample '.Str::plural('price', $count).'.' : __('No sample prices to remove.'));
    }

    /** Set a manual quote (FR-33). It replaces any quote in force for this mineral. */
    public function setQuote(Auditor $auditor): void
    {
        $this->authorize('prices.override');
        $mineral = $this->mineral();
        $max = (int) setting('prices.quote_max_days');
        $today = now(self::zone())->toDateString();

        $data = $this->validate([
            'quote.amount' => ['required', 'numeric', 'gt:0', 'max:1000000000'],
            'quote.unit' => ['required', Rule::in(array_keys(Lists::options('units')))],
            'quote.basis' => ['nullable', 'string', 'max:120'],
            'quote.reason' => ['required', 'string', 'min:5', 'max:500'],
            'quote.expires_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$today, 'before_or_equal:'.now(self::zone())->addDays($max)->toDateString()],
        ], [
            'quote.expires_on.after_or_equal' => __('The quote must last until today at least.'),
            'quote.expires_on.before_or_equal' => __('A quote can last ').$max.' '.Str::plural('day', $max).__(' at most (Settings → Prices).'),
        ], ['quote.amount' => 'price', 'quote.unit' => 'unit', 'quote.basis' => 'basis', 'quote.reason' => 'reason', 'quote.expires_on' => __('end date')])['quote'];

        $mineral->quotes()->active()->get()->each(fn (PriceQuote $q) => $q->update(['ended_at' => now(), 'ended_by' => auth()->id()]));

        $quote = $mineral->quotes()->create([
            'amount' => round((float) $data['amount'], 4),
            'unit' => $data['unit'],
            'basis' => trim((string) $data['basis']) ?: null,
            'reason' => trim($data['reason']),
            'expires_at' => Carbon::parse($data['expires_on'], self::zone())->endOfDay()->utc(),
            'created_by' => auth()->id(),
        ]);
        $auditor->record('price.quoted', $quote, ['title' => $mineral->name, 'amount' => $quote->amount, 'unit' => $quote->unit,
            'reason' => $quote->reason, 'expires_at' => $quote->expires_at->toIso8601String()]);

        $this->loadQuote();
        $this->dispatch('toast', message: __('Quote set for ').$mineral->name.'.');
    }

    /** End a quote before it expires; the latest entry shows again. */
    public function endQuote(int $id, Auditor $auditor): void
    {
        $this->authorize('prices.override');
        $mineral = $this->mineral();
        $quote = $mineral->quotes()->active()->whereKey($id)->firstOrFail();
        $quote->update(['ended_at' => now(), 'ended_by' => auth()->id()]);
        $auditor->record('price.quote_ended', $quote, ['title' => $mineral->name, 'amount' => $quote->amount, 'unit' => $quote->unit]);
        $this->dispatch('toast', message: __('Quote ended. The site shows the latest entry again.'));
    }

    /** Reported global demand (FR-32): every part is required, so the site never shows a figure without its year and source. */
    public function saveDemand(Auditor $auditor): void
    {
        $this->authorize('minerals.update');
        $mineral = $this->mineral();

        $data = $this->validate([
            'demand.value' => ['required', 'numeric', 'gt:0', 'max:1000000000000'],
            'demand.unit' => ['required', 'string', 'max:20'],
            'demand.year' => ['required', 'integer', 'min:1950', 'max:'.now()->year],
            'demand.source' => ['required', 'string', 'max:255'],
        ], [], ['demand.value' => 'figure', 'demand.unit' => 'unit', 'demand.year' => 'year', 'demand.source' => 'source'])['demand'];

        $before = $mineral->demand();
        $mineral->update([
            'demand_value' => round((float) $data['value'], 3),
            'demand_unit' => trim($data['unit']),
            'demand_year' => (int) $data['year'],
            'demand_source' => trim($data['source']),
            'updated_by' => auth()->id(),
        ]);
        $auditor->record('mineral.demand_updated', $mineral, ['title' => $mineral->name, 'from' => $before, 'to' => $mineral->demand()]);
        $this->loadDemand();
        $this->dispatch('toast', message: __('Demand saved.'));
    }

    public function clearDemand(Auditor $auditor): void
    {
        $this->authorize('minerals.update');
        $mineral = $this->mineral();
        if ($before = $mineral->demand()) {
            $mineral->update(['demand_value' => null, 'demand_unit' => null, 'demand_year' => null, 'demand_source' => null, 'updated_by' => auth()->id()]);
            $auditor->record('mineral.demand_cleared', $mineral, ['title' => $mineral->name, 'from' => $before]);
        }
        $this->resetValidation();
        $this->loadDemand();
        $this->dispatch('toast', message: __('Demand removed.'));
    }

    /** Set where this mineral's price comes from automatically (FR-34). */
    public function saveFeed(Auditor $auditor): void
    {
        $this->authorize('settings.prices');
        $mineral = $this->mineral();
        $data = $this->validate([
            'feed.source' => ['required', Rule::in(array_keys(PriceFeed::SOURCES))],
            'feed.symbol' => ['required', 'string', 'max:80'],
            'feed.factor' => ['required', 'numeric', 'gt:0', 'max:100000000'],
            'feed.unit' => ['required', Rule::in(array_keys(Lists::options('units', $mineral->priceFeed?->unit)))],
            'feed.basis' => ['nullable', 'string', 'max:120'],
            'feed.stale_hours' => ['nullable', 'integer', 'min:1', 'max:8760'],
            'feed.active' => ['boolean'],
        ], [], ['feed.source' => __('source'), 'feed.symbol' => __('code'), 'feed.factor' => __('factor'), 'feed.unit' => __('unit'),
            'feed.basis' => __('basis'), 'feed.stale_hours' => __('out of date after')])['feed'];

        $before = $mineral->priceFeed?->only(['source', 'symbol', 'factor', 'unit', 'basis', 'stale_hours', 'active']);
        $feed = $mineral->priceFeed()->updateOrCreate([], [
            'source' => $data['source'], 'symbol' => trim($data['symbol']), 'factor' => (float) $data['factor'], 'unit' => $data['unit'],
            'basis' => trim((string) $data['basis']) ?: null, 'stale_hours' => filled($data['stale_hours']) ? (int) $data['stale_hours'] : null,
            'active' => (bool) $data['active'], 'updated_by' => auth()->id(),
        ]);
        $auditor->record($before ? 'price.feed_changed' : 'price.feed_added', $feed, ['title' => $mineral->name, 'from' => $before,
            'to' => $feed->only(['source', 'symbol', 'factor', 'unit', 'basis', 'stale_hours', 'active'])]);
        $this->loadFeed();
        $this->dispatch('toast', message: __('Feed saved for :name.', ['name' => $mineral->name]));
    }

    public function removeFeed(Auditor $auditor): void
    {
        $this->authorize('settings.prices');
        $mineral = $this->mineral();
        if ($feed = $mineral->priceFeed) {
            $auditor->record('price.feed_removed', $mineral, ['title' => $mineral->name, 'from' => $feed->only(['source', 'symbol', 'factor', 'unit'])]);
            $feed->delete();
        }
        $this->loadFeed();
        $this->dispatch('toast', message: __('Feed removed. Prices already fetched stay.'));
    }

    /** Ask this mineral's source now, whenever it was last asked. */
    public function fetchFeed(PriceFeeds $feeds): void
    {
        $this->authorize('settings.prices');
        $feed = $this->mineral()->priceFeed;
        if (! $feed) {
            return;
        }
        $result = $feeds->run(true, collect([$feed]));
        $feed->refresh();
        $this->resetPage();
        $this->loadForm();
        $this->dispatch('toast', message: $feed->last_error
            ? __('The feed failed: :error', ['error' => $feed->last_error])
            : __(':count new or changed prices.', ['count' => $result['prices']]));
    }

    public function render()
    {
        $user = auth()->user();
        $mineral = Mineral::with(['prices', 'priceFeed', 'quotes.author:id,name', 'quotes.ender:id,name'])->where('slug', $this->slug)->first();
        $staleHours = $mineral ? ($mineral->toAtlas()['staleHours'] ?? (int) setting('prices.stale_hours')) : 0;
        $latest = fn (string $column) => Price::select($column)->whereColumn('mineral_id', 'minerals.id')->orderByDesc('recorded_on')->limit(1);

        return view('livewire.dashboard.prices', [
            'minerals' => Mineral::query()
                ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', '%'.$this->search.'%')->orWhere('formula', 'like', '%'.$this->search.'%')))
                ->select(['id', 'slug', 'name', 'published'])
                ->addSelect(['latest_amount' => $latest('amount'), 'latest_unit' => $latest('unit'), 'latest_on' => $latest('recorded_on'),
                    'latest_source' => $latest('source'), 'latest_by' => $latest('created_by')])
                ->with('priceFeed')
                ->withExists(['quotes as quoted' => fn ($q) => $q->active()])
                ->orderBy('sort')->orderBy('name')->get(),
            'mineral' => $mineral,
            'summary' => $mineral?->priceSummary() ?? [null, null, []],
            'entries' => $mineral ? $mineral->prices()->reorder()->orderByDesc('recorded_on')->with(['author:id,name', 'editor:id,name'])->paginate(15) : null,
            'samples' => $mineral ? $mineral->prices->where('sample', true)->count() : 0,
            'units' => collect(Lists::options('units', $this->editing ? $this->form['unit'] : null))->map(fn ($label, $short) => "$label (/$short)")->all(),
            'quoteUnits' => collect(Lists::options('units'))->map(fn ($label, $short) => "$label (/$short)")->all(),
            'activeQuote' => $mineral?->activeQuote(),
            'pastQuotes' => $mineral ? $mineral->quotes->reject(fn (PriceQuote $q) => $q->isActive())->take(5) : collect(),
            'stale' => $mineral && ($last = $mineral->prices->last()) ? HomeContent::isStale($last->recorded_on->toDateString(), $staleHours) : false,
            'staleHours' => $staleHours,
            'feedSources' => PriceFeed::SOURCES,
            'feedReady' => collect(array_keys(PriceFeed::SOURCES))->mapWithKeys(fn ($s) => [$s => app(PriceFeeds::class)->source($s)->ready()])->all(),
            'feedsOn' => (bool) setting('prices.feeds_enabled'),
            'quoteMax' => now(self::zone())->addDays((int) setting('prices.quote_max_days'))->toDateString(),
            'today' => now(self::zone())->toDateString(),
            'can' => ['create' => $user->can('prices.create'), 'update' => $user->can('prices.update'),
                'override' => $user->can('prices.override'), 'demand' => $user->can('minerals.update'), 'feeds' => $user->can('settings.prices')],
        ]);
    }

    private function mineral(): Mineral
    {
        return Mineral::where('slug', $this->slug)->firstOrFail();
    }

    /** An entry of the open mineral. */
    private function entry(int $id): Price
    {
        return $this->mineral()->prices()->whereKey($id)->firstOrFail();
    }

    /** A new entry: today, in the unit and from the source of the latest price. */
    private function loadForm(): void
    {
        $last = Price::whereHas('mineral', fn ($q) => $q->where('slug', $this->slug))->orderByDesc('recorded_on')->first();

        $units = Lists::options('units');
        $this->form = [
            'amount' => '',
            'unit' => $last && isset($units[$last->unit]) ? $last->unit : (string) array_key_first($units),
            'basis' => $last ? (string) $last->basis : '',
            'recorded_on' => today()->toDateString(),
            'source' => $last && ! $last->sample ? (string) $last->source : '',
        ];
    }

    /** A new quote: in the unit and on the basis of the latest price, ending in a week (or sooner if Settings say so). */
    private function loadQuote(): void
    {
        $last = Price::whereHas('mineral', fn ($q) => $q->where('slug', $this->slug))->orderByDesc('recorded_on')->first();
        $units = Lists::options('units');
        $this->quote = [
            'amount' => '',
            'unit' => $last && isset($units[$last->unit]) ? $last->unit : (string) array_key_first($units),
            'basis' => $last ? (string) $last->basis : '',
            'reason' => '',
            'expires_on' => now(self::zone())->addDays(min(7, (int) setting('prices.quote_max_days')))->toDateString(),
        ];
    }

    private function loadFeed(): void
    {
        $feed = Mineral::where('slug', $this->slug)->first()?->priceFeed;
        $units = Lists::options('units');
        $this->feed = [
            'source' => $feed->source ?? 'worldbank',
            'symbol' => $feed->symbol ?? '',
            'factor' => $feed ? (string) $feed->factor : '1',
            'unit' => $feed->unit ?? (string) array_key_first($units),
            'basis' => (string) ($feed->basis ?? ''),
            'stale_hours' => $feed && $feed->stale_hours ? (string) $feed->stale_hours : '',
            'active' => $feed ? $feed->active : true,
        ];
    }

    private function loadDemand(): void
    {
        $demand = Mineral::where('slug', $this->slug)->first()?->demand();
        $this->demand = [
            'value' => $demand ? (string) $demand['value'] : '',
            'unit' => $demand['unit'] ?? '',
            'year' => $demand ? (string) $demand['year'] : '',
            'source' => $demand['source'] ?? '',
        ];
    }

    /** Dates people type are in the display timezone (Settings → Numbers, money and dates). */
    private static function zone(): string
    {
        return (string) setting('formats.timezone', config('app.timezone'));
    }
}
