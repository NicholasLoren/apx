<?php

namespace App\Livewire\Dashboard;

use App\Models\District;
use App\Models\GeoFeature;
use App\Models\Mineral;
use App\Support\Atlas\GeoImport;
use App\Support\Auditor;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * Atlas content → Geology on the map (FR-24). Staff add, correct, hide or import the
 * cited points shown as occurrences and deposits on the atlas map. minerals.browse to
 * see, minerals.update to change.
 */
class GeoFeatures extends Component
{
    use WithFileUploads, WithPagination;

    #[Url(as: 'layer', except: 'all')]
    public string $layer = 'all';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Locked]
    public ?int $editing = null;

    public bool $creating = false;

    public array $form = [];

    public $file = null;

    public string $importSource = '';

    public string $importDate = '';

    public bool $replace = false;

    /** @var list<string> */
    public array $importErrors = [];

    public function mount(): void
    {
        $this->authorize('minerals.browse');
        $this->loadForm(null);
    }

    public function updating($name): void
    {
        if (in_array($name, ['layer', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function create(): void
    {
        $this->authorize('minerals.update');
        $this->creating = true;
        $this->editing = null;
        $this->resetValidation();
        $this->loadForm(null);
    }

    public function open(int $id): void
    {
        $this->authorize('minerals.browse');
        $this->editing = GeoFeature::findOrFail($id)->id;
        $this->creating = false;
        $this->resetValidation();
        $this->loadForm(GeoFeature::find($id));
    }

    public function close(): void
    {
        $this->editing = null;
        $this->creating = false;
    }

    public function save(Auditor $auditor): void
    {
        $this->authorize('minerals.update');
        $data = $this->validate([
            'form.layer' => ['required', Rule::in(array_keys(GeoFeature::LAYERS))],
            'form.name' => ['required', 'string', 'max:160'],
            'form.mineral_id' => ['nullable', 'integer', 'exists:minerals,id'],
            'form.commodity' => ['nullable', 'string', 'max:120'],
            'form.district_id' => ['nullable', 'integer', 'exists:districts,id'],
            'form.kind' => ['nullable', 'string', 'max:120'],
            'form.grade' => ['nullable', 'string', 'max:160'],
            'form.resource' => ['nullable', 'string', 'max:160'],
            'form.latitude' => ['required', 'numeric', 'between:-1.6,4.3'],
            'form.longitude' => ['required', 'numeric', 'between:29.5,35.1'],
            'form.source' => ['required', 'string', 'max:255'],
            'form.source_date' => ['required', 'date', 'before_or_equal:today'],
            'form.published' => ['boolean'],
        ], [
            'form.latitude.between' => __('Enter a latitude inside Uganda, between -1.6 and 4.3.'),
            'form.longitude.between' => __('Enter a longitude inside Uganda, between 29.5 and 35.1.'),
            'form.source.required' => __('Cite where the point comes from, such as "DGSM mineral occurrence database".'),
        ], ['form.source_date' => 'date of the source'])['form'];

        $data = array_map(fn ($v) => $v === '' ? null : $v, $data) + ['updated_by' => auth()->id()];
        $feature = $this->editing ? GeoFeature::findOrFail($this->editing) : new GeoFeature;
        $feature->fill($data)->save();
        $auditor->record($this->creating ? 'geology.created' : 'geology.updated', $feature, ['name' => $feature->name, 'layer' => $feature->layer]);
        $this->creating = false;
        $this->editing = $feature->id;
        $this->dispatch('toast', message: __('Saved. The atlas map shows it now.'));
    }

    public function delete(Auditor $auditor): void
    {
        $this->authorize('minerals.update');
        $feature = GeoFeature::findOrFail($this->editing);
        $auditor->record('geology.deleted', $feature, ['name' => $feature->name, 'source' => $feature->source]);
        $feature->delete();
        $this->close();
        $this->dispatch('toast', message: __('Point removed from the map.'));
    }

    public function import(GeoImport $reader, Auditor $auditor): void
    {
        $this->authorize('minerals.update');
        $this->validate([
            'file' => ['required', 'file', 'max:10240', 'mimes:csv,txt,json,geojson'],
            'importSource' => ['nullable', 'string', 'max:255'],
            'importDate' => ['nullable', 'date'],
        ], [], ['file' => 'file']);

        $extension = strtolower($this->file->getClientOriginalExtension());
        $result = $reader->read($this->file->getRealPath(), $extension === 'csv' || $extension === 'txt' ? 'csv' : 'geojson', $this->importSource ?: null, $this->importDate ?: null);
        $this->importErrors = array_slice($result['errors'], 0, 50);
        if (! $result['rows']) {
            $this->addError('file', __('No point could be imported. Check the columns and that every row has a source and date.'));

            return;
        }

        \DB::transaction(function () use ($result) {
            if ($this->replace) {
                GeoFeature::query()->delete();
            }
            foreach ($result['rows'] as $row) {
                GeoFeature::create($row + ['published' => true, 'updated_by' => auth()->id()]);
            }
        });
        $auditor->record('geology.imported', null, ['rows' => count($result['rows']), 'skipped' => count($result['errors']), 'replaced' => $this->replace, 'file' => $this->file->getClientOriginalName()]);
        $this->reset('file', 'replace');
        $this->dispatch('toast', message: trans_choice(':count point imported.|:count points imported.', count($result['rows'])).($result['errors'] ? ' '.trans_choice(':count row skipped.|:count rows skipped.', count($result['errors'])) : ''));
    }

    public function render()
    {
        return view('livewire.dashboard.geo-features', [
            'features' => GeoFeature::with('mineral:id,name', 'district:id,name')
                ->when($this->layer !== 'all', fn ($q) => $q->where('layer', $this->layer))
                ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', '%'.$this->search.'%')->orWhere('commodity', 'like', '%'.$this->search.'%')->orWhereHas('mineral', fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))))
                ->orderBy('name')->paginate(25),
            'counts' => GeoFeature::selectRaw('layer, count(*) as n')->groupBy('layer')->pluck('n', 'layer'),
            'minerals' => Mineral::orderBy('name')->pluck('name', 'id')->all(),
            'districts' => District::orderBy('name')->pluck('name', 'id')->all(),
            'canEdit' => auth()->user()->can('minerals.update'),
        ]);
    }

    private function loadForm(?GeoFeature $f): void
    {
        $this->form = [
            'layer' => $f->layer ?? 'occurrence', 'name' => $f->name ?? '', 'mineral_id' => $f?->mineral_id ? (string) $f->mineral_id : '',
            'commodity' => $f->commodity ?? '', 'district_id' => $f?->district_id ? (string) $f->district_id : '', 'kind' => $f->kind ?? '',
            'grade' => $f->grade ?? '', 'resource' => $f->resource ?? '', 'latitude' => (string) ($f->latitude ?? ''), 'longitude' => (string) ($f->longitude ?? ''),
            'source' => $f->source ?? '', 'source_date' => $f?->source_date?->toDateString() ?? '', 'published' => $f->published ?? true,
        ];
    }
}
