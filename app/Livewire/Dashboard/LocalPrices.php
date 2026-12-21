<?php

namespace App\Livewire\Dashboard;

use App\Models\District;
use App\Models\Listing;
use App\Models\LocalPrice;
use App\Models\Mineral;
use App\Support\Auditor;
use App\Support\Lists\Lists;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Local buying prices for one mineral (FR-35), inside Dashboard → Prices:
 * what buyers in Uganda paid, by place. prices.browse sees them,
 * prices.create records one, prices.update corrects or removes one. Kept
 * apart from the benchmark: nothing here changes the price on the site.
 */
class LocalPrices extends Component
{
    use WithPagination;

    #[Locked]
    public int $mineralId;

    #[Locked]
    public ?int $editing = null;

    /** @var array{amount: string, currency: string, unit: string, district: string, place: string, recorded_on: string, source: string} */
    public array $form = [];

    public function mount(int $mineralId): void
    {
        $this->authorize('prices.browse');
        $this->mineralId = $mineralId;
        $this->loadForm();
    }

    public function edit(int $id): void
    {
        $this->authorize('prices.update');
        $entry = $this->entry($id);
        $this->editing = $entry->id;
        $this->resetValidation();
        $decimals = Listing::CURRENCIES[$entry->currency] ?? 2;
        $this->form = [
            'amount' => (string) ($entry->price_minor / (10 ** $decimals)),
            'currency' => $entry->currency,
            'unit' => $entry->unit,
            'district' => (string) $entry->district?->slug,
            'place' => (string) $entry->place,
            'recorded_on' => $entry->recorded_on->toDateString(),
            'source' => $entry->source,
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
        $entry = $this->editing ? $this->entry($this->editing) : null;

        $data = $this->validate([
            'form.amount' => ['required', 'numeric', 'gt:0', 'max:100000000000'],
            'form.currency' => ['required', Rule::in($this->currencies($entry?->currency))],
            'form.unit' => ['required', Rule::in(array_keys(Lists::options('units', $entry?->unit)))],
            'form.district' => ['required', Rule::exists('districts', 'slug')],
            'form.place' => ['nullable', 'string', 'max:120'],
            'form.recorded_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:'.now(self::zone())->toDateString()],
            'form.source' => ['required', 'string', 'min:3', 'max:255'],
        ], [
            'form.recorded_on.before_or_equal' => __('The date cannot be in the future.'),
            'form.source.required' => __('Say who reported the price, for example "Phone survey of buyers".'),
            'form.district.required' => __('Choose the district where the price was paid.'),
        ], ['form.amount' => 'price', 'form.currency' => 'currency', 'form.unit' => 'unit', 'form.district' => 'district',
            'form.place' => 'place', 'form.recorded_on' => 'date', 'form.source' => 'source'])['form'];

        $values = [
            'price_minor' => (int) round((float) $data['amount'] * (10 ** (Listing::CURRENCIES[$data['currency']] ?? 2))),
            'currency' => $data['currency'],
            'unit' => $data['unit'],
            'district_id' => District::where('slug', $data['district'])->value('id'),
            'place' => trim((string) $data['place']) ?: null,
            'recorded_on' => $data['recorded_on'],
            'source' => trim($data['source']),
            'updated_by' => auth()->id(),
        ];
        $mineral = $this->mineral();

        if ($entry) {
            $before = $this->snapshot($entry);
            $entry->update($values);
            $after = $this->snapshot($entry->fresh('district'));
            $changes = collect($after)->filter(fn ($v, $k) => $before[$k] !== $v)->map(fn ($v, $k) => ['from' => $before[$k], 'to' => $v])->all();
            if ($changes) {
                $auditor->record('local_price.corrected', $entry, ['title' => $mineral->name, 'changes' => $changes]);
            }
            $message = $changes ? __('Local price corrected.') : __('No changes to save.');
        } else {
            $entry = $mineral->localPrices()->create($values + ['created_by' => auth()->id()]);
            $auditor->record('local_price.recorded', $entry, ['title' => $mineral->name] + $this->snapshot($entry->load('district')));
            $message = __('Local price recorded for ').$mineral->name.'.';
        }

        $this->editing = null;
        $this->loadForm($data);
        $this->dispatch('toast', message: $message);
    }

    public function delete(int $id, Auditor $auditor): void
    {
        $this->authorize('prices.update');
        $entry = $this->entry($id);
        $auditor->record('local_price.removed', null, ['title' => $this->mineral()->name] + $this->snapshot($entry));
        $entry->delete();
        if ($this->editing === $id) {
            $this->cancelEdit();
        }
        $this->dispatch('toast', message: __('Local price removed.'));
    }

    public function render()
    {
        $user = auth()->user();
        $unitKeep = $this->editing ? $this->form['unit'] : null;

        return view('livewire.dashboard.local-prices', [
            'mineral' => $this->mineral(),
            'entries' => LocalPrice::where('mineral_id', $this->mineralId)->orderByDesc('recorded_on')->orderByDesc('id')
                ->with(['district:id,name', 'author:id,name', 'editor:id,name'])->paginate(10, pageName: 'local'),
            'currencies' => array_combine($c = $this->currencies($this->editing ? $this->form['currency'] : null), $c),
            'units' => collect(Lists::options('units', $unitKeep))->map(fn ($label, $short) => "$label (/$short)")->all(),
            'districts' => District::orderBy('name')->pluck('name', 'slug')->all(),
            'today' => now(self::zone())->toDateString(),
            'can' => ['create' => $user->can('prices.create'), 'update' => $user->can('prices.update')],
        ]);
    }

    private function mineral(): Mineral
    {
        return Mineral::findOrFail($this->mineralId);
    }

    private function entry(int $id): LocalPrice
    {
        return LocalPrice::where('mineral_id', $this->mineralId)->with('district')->findOrFail($id);
    }

    /** What the audit log keeps: readable values, no ids. */
    private function snapshot(LocalPrice $p): array
    {
        return ['price' => $p->shown(), 'where' => $p->location(), 'recorded_on' => $p->recorded_on->toDateString(), 'source' => $p->source];
    }

    /** The currencies Settings offer, plus `$keep` when correcting an older entry. @return list<string> */
    private function currencies(?string $keep = null): array
    {
        $offered = setting('formats.currencies', ['USD', 'UGX']);

        return array_values(array_unique(array_filter([...$offered, $keep])));
    }

    /** A new entry: today, and the currency, unit, district and source of the last one entered, so a survey goes quickly. */
    private function loadForm(?array $last = null): void
    {
        if ($last === null && $p = LocalPrice::where('mineral_id', $this->mineralId)->latest('id')->with('district:id,slug')->first()) {
            $last = ['currency' => $p->currency, 'unit' => $p->unit, 'source' => $p->source, 'district' => $p->district?->slug];
        }
        $previous = $last ?? [];
        $currencies = $this->currencies();
        $units = Lists::options('units');

        $this->form = [
            'amount' => '',
            'currency' => in_array($previous['currency'] ?? null, $currencies, true) ? $previous['currency'] : (in_array('UGX', $currencies, true) ? 'UGX' : $currencies[0]),
            'unit' => isset($units[$previous['unit'] ?? '']) ? $previous['unit'] : (isset($units['kg']) ? 'kg' : (string) array_key_first($units)),
            'district' => (string) ($previous['district'] ?? ''),
            'place' => '',
            'recorded_on' => now(self::zone())->toDateString(),
            'source' => (string) ($previous['source'] ?? ''),
        ];
    }

    private static function zone(): string
    {
        return (string) setting('formats.timezone', config('app.timezone'));
    }
}
