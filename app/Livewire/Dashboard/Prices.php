<?php

namespace App\Livewire\Dashboard;

use App\Models\Mineral;
use App\Models\Price;
use App\Support\Auditor;
use App\Support\Format;
use App\Support\Lists\Lists;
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

    /** @var array{amount: string, unit: string, recorded_on: string, source: string} */
    public array $form = [];

    public function mount(): void
    {
        $this->authorize('prices.browse');
        if (! Mineral::where('slug', $this->slug)->exists()) {
            $this->slug = (string) Mineral::orderBy('sort')->orderBy('name')->value('slug');
        }
        $this->loadForm();
    }

    public function updatedSlug(): void
    {
        $this->authorize('prices.browse');
        $this->editing = null;
        $this->resetValidation();
        $this->resetPage();
        $this->loadForm();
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
            'form.recorded_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:'.today()->toDateString(),
                Rule::unique('prices', 'recorded_on')->where('mineral_id', $mineral->id)->where('sample', false)->ignore($entry?->id)],
            'form.source' => ['nullable', 'string', 'max:255'],
        ], [
            'form.recorded_on.unique' => 'There is a price for this day already. Correct that entry instead.',
            'form.recorded_on.before_or_equal' => 'The date cannot be in the future.',
        ], ['form.amount' => 'price', 'form.unit' => 'unit', 'form.recorded_on' => 'date', 'form.source' => 'source'])['form'];

        $values = [
            'amount' => round((float) $data['amount'], 4),
            'unit' => $data['unit'],
            'recorded_on' => $data['recorded_on'],
            'source' => trim((string) $data['source']) ?: null,
            'sample' => false,
            'updated_by' => auth()->id(),
        ];
        $title = $mineral->name.', '.Format::date(Carbon::parse($data['recorded_on']));

        // A real price replaces a sample price on the same day.
        $mineral->prices()->where('sample', true)->whereDate('recorded_on', $data['recorded_on'])->whereKeyNot($entry?->id ?? 0)->get()->each->delete();

        if ($entry) {
            $before = $entry->only(['amount', 'unit', 'recorded_on', 'source', 'sample']);
            $before['recorded_on'] = $entry->recorded_on->toDateString();
            $entry->update($values);
            $changes = collect($entry->getChanges())->only(['amount', 'unit', 'recorded_on', 'source', 'sample'])
                ->map(fn ($to, $key) => ['from' => $before[$key] ?? null, 'to' => $key === 'recorded_on' ? $entry->recorded_on->toDateString() : $entry->{$key}])->all();
            if ($changes) {
                $auditor->record('price.corrected', $entry, ['title' => $title, 'changes' => $changes]);
            }
            $message = $changes ? 'Entry corrected.' : 'No changes to save.';
        } else {
            $entry = $mineral->prices()->create($values + ['created_by' => auth()->id()]);
            $auditor->record('price.recorded', $entry, ['title' => $title, 'amount' => $entry->amount, 'unit' => $entry->unit]);
            $message = 'Price recorded for '.$mineral->name.'.';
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
        $this->dispatch('toast', message: 'Entry removed.');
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
        $this->dispatch('toast', message: $count ? 'Removed '.$count.' sample '.Str::plural('price', $count).'.' : 'No sample prices to remove.');
    }

    public function render()
    {
        $user = auth()->user();
        $mineral = Mineral::with('prices')->where('slug', $this->slug)->first();
        $latest = fn (string $column) => Price::select($column)->whereColumn('mineral_id', 'minerals.id')->orderByDesc('recorded_on')->limit(1);

        return view('livewire.dashboard.prices', [
            'minerals' => Mineral::query()
                ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', '%'.$this->search.'%')->orWhere('formula', 'like', '%'.$this->search.'%')))
                ->select(['id', 'slug', 'name', 'published'])
                ->addSelect(['latest_amount' => $latest('amount'), 'latest_unit' => $latest('unit'), 'latest_on' => $latest('recorded_on')])
                ->orderBy('sort')->orderBy('name')->get(),
            'mineral' => $mineral,
            'summary' => $mineral?->priceSummary() ?? [null, null, []],
            'entries' => $mineral ? $mineral->prices()->reorder()->orderByDesc('recorded_on')->with(['author:id,name', 'editor:id,name'])->paginate(15) : null,
            'samples' => $mineral ? $mineral->prices->where('sample', true)->count() : 0,
            'units' => collect(Lists::options('units', $this->editing ? $this->form['unit'] : null))->map(fn ($label, $short) => "$label (/$short)")->all(),
            'can' => ['create' => $user->can('prices.create'), 'update' => $user->can('prices.update')],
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
            'recorded_on' => today()->toDateString(),
            'source' => $last && ! $last->sample ? (string) $last->source : '',
        ];
    }
}
