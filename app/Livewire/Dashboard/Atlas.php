<?php

namespace App\Livewire\Dashboard;

use App\Models\District;
use App\Models\Mineral;
use App\Models\MineralGroup;
use App\Support\Auditor;
use App\Support\GlbFile;
use App\Support\HomeContent;
use App\Support\WebpImage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Dashboard → Atlas content (FR-20, FR-21): the minerals on the public atlas,
 * their districts, stated resource, stage, text, source and photo. Needs
 * minerals.browse to open, minerals.update to change, minerals.create to add
 * and minerals.delete to remove one no listing is tagged with.
 */
class Atlas extends Component
{
    use WithFileUploads;

    /** The mineral being edited, by slug; empty while adding one. */
    #[Url(as: 'mineral', except: '')]
    public string $slug = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Locked]
    public bool $creating = false;

    /** @var array<string, mixed> */
    public array $form = [];

    public $photo = null;

    /** T-21: a 3D model (.glb), checked by App\Support\GlbFile. */
    public $model3d = null;

    public function mount(): void
    {
        $this->authorize('minerals.browse');

        if (! $this->creating && ! Mineral::where('slug', $this->slug)->exists()) {
            $this->slug = (string) Mineral::orderBy('sort')->orderBy('name')->value('slug');
        }
        $this->loadForm();
    }

    public function updatedSlug(): void
    {
        $this->authorize('minerals.browse');
        $this->creating = false;
        $this->resetValidation();
        $this->loadForm();
    }

    public function create(): void
    {
        $this->authorize('minerals.create');
        $this->creating = true;
        $this->slug = '';
        $this->resetValidation();
        $this->loadForm();
    }

    public function cancelCreate(): void
    {
        $this->creating = false;
        $this->mount();
    }

    public function save(Auditor $auditor): void
    {
        $mineral = $this->creating ? new Mineral : $this->mineral();
        $this->authorize($this->creating ? 'minerals.create' : 'minerals.update');

        $data = $this->validate($this->rules($mineral), [], $this->attributes())['form'];
        $districtIds = array_values(array_unique(array_map('intval', $data['districts'] ?? [])));
        unset($data['districts']);
        $data['specimen'] = $data['specimen'] ?: null;
        $data['updated_by'] = auth()->id();

        if ($this->creating) {
            $data['slug'] = $this->uniqueSlug($data['name']);
            $data['sort'] = (int) Mineral::max('sort') + 1;
            $mineral = Mineral::create($data);
            $mineral->districts()->sync($districtIds);
            HomeContent::forgetAtlas();
            $auditor->record('mineral.created', $mineral, ['title' => $mineral->name]);
            $this->creating = false;
            $this->slug = $mineral->slug;
            $message = $mineral->name.__(' added to the atlas.');
        } else {
            $before = $mineral->only(array_keys($data));
            $districtsBefore = $mineral->districts()->pluck('name')->all();
            $mineral->update($data);
            $changes = collect($mineral->getChanges())->except(['updated_at', 'updated_by'])
                ->map(fn ($to, $key) => ['from' => $before[$key] ?? null, 'to' => $mineral->{$key}])->all();

            // FR-22: districts are links to canonical districts, audited by name.
            $synced = $mineral->districts()->sync($districtIds);
            if (array_filter($synced)) {
                $changes['districts'] = ['from' => $districtsBefore, 'to' => $mineral->districts()->pluck('name')->all()];
                $mineral->forceFill(['updated_by' => auth()->id()])->touch();
            }
            if ($changes) {
                $auditor->record('mineral.updated', $mineral, ['title' => $mineral->name, 'changes' => $changes]);
            }
            $message = $changes ? $mineral->name.' saved.' : __('No changes to save.');
        }

        $this->loadForm();
        $this->dispatch('toast', message: $message);
    }

    public function updatedPhoto(Auditor $auditor): void
    {
        $this->authorize('minerals.update');
        $mineral = $this->mineral();
        $mb = (int) setting('uploads.photo_mb', 10);
        $this->validate(
            ['photo' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:'.$mb * 1024, 'dimensions:min_width=400,min_height=400,max_width=10000,max_height=10000']],
            ['photo.max' => __('The photo can be up to :mb MB.', ['mb' => $mb]), 'photo.dimensions' => __('The photo needs to be at least 400 × 400 pixels.')],
        );

        $mineral->addMedia(WebpImage::make($this->photo->getRealPath(), 1600))
            ->usingFileName(Str::random(40).'.webp')->toMediaCollection('photo');
        $mineral->touch();
        $auditor->record('mineral.photo_changed', $mineral, ['title' => $mineral->name]);
        $this->reset('photo');
        $this->dispatch('toast', message: __('Photo saved. It shows on the ').$mineral->name.' page.');
    }

    /** T-21: check and store a 3D model as soon as it arrives. */
    public function updatedModel3d(Auditor $auditor): void
    {
        $this->authorize('minerals.update');
        $mineral = $this->mineral();
        $mb = (int) setting('uploads.model_mb');
        $this->validate(
            ['model3d' => ['required', 'file', 'extensions:glb', 'max:'.$mb * 1024, function (string $attribute, $value, \Closure $fail) {
                if ($value && ($problem = GlbFile::problem($value->getRealPath()))) {
                    $fail($problem);
                }
            }]],
            ['model3d.extensions' => __('Upload the 3D model as a .glb file (binary glTF).'), 'model3d.max' => __('The 3D model can be up to :mb MB.', ['mb' => $mb])],
        );

        $mineral->addMedia($this->model3d->getRealPath())->usingFileName(Str::random(40).'.glb')
            ->usingName(pathinfo($this->model3d->getClientOriginalName(), PATHINFO_FILENAME))->toMediaCollection('model');
        $mineral->touch();
        $auditor->record('mineral.model_changed', $mineral, ['title' => $mineral->name]);
        $this->reset('model3d');
        $this->dispatch('toast', message: __('3D model saved. It shows on the ').$mineral->name.' page.');
    }

    public function removeModel(Auditor $auditor): void
    {
        $this->authorize('minerals.update');
        $mineral = $this->mineral();
        $mineral->clearMediaCollection('model');
        $mineral->touch();
        $auditor->record('mineral.model_changed', $mineral, ['title' => $mineral->name, 'removed' => true]);
        $this->dispatch('toast', message: __('3D model removed.'));
    }

    public function removePhoto(Auditor $auditor): void
    {
        $this->authorize('minerals.update');
        $mineral = $this->mineral();
        $mineral->clearMediaCollection('photo');
        $mineral->touch();
        $auditor->record('mineral.photo_changed', $mineral, ['title' => $mineral->name, 'removed' => true]);
        $this->dispatch('toast', message: __('Photo removed.'));
    }

    public function delete(Auditor $auditor): void
    {
        $this->authorize('minerals.delete');
        $mineral = $this->mineral();

        if ($mineral->listings()->withTrashed()->exists()) {
            $this->dispatch('toast', message: __('Listings are tagged with ').$mineral->name.__('. Hide it from the atlas instead.'));

            return;
        }

        $auditor->record('mineral.deleted', $mineral, ['title' => $mineral->name]);
        $mineral->clearMediaCollection('photo');
        $mineral->clearMediaCollection('model');
        $mineral->delete();
        $this->slug = '';
        $this->mount();
        $this->dispatch('toast', message: $mineral->name.__(' removed from the atlas.'));
    }

    public function render()
    {
        $user = auth()->user();
        $mineral = $this->creating ? null : Mineral::with(['media', 'editor:id,name'])->withCount('listings')->where('slug', $this->slug)->first();

        return view('livewire.dashboard.atlas', [
            'minerals' => Mineral::with('group:id,name')
                ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', '%'.$this->search.'%')->orWhere('formula', 'like', '%'.$this->search.'%')))
                ->orderBy('sort')->orderBy('name')->get(['id', 'slug', 'name', 'formula', 'mineral_group_id', 'published']),
            'mineral' => $mineral,
            'groups' => MineralGroup::where(fn ($q) => $q->where('hidden', false)->when($mineral?->mineral_group_id, fn ($q, $id) => $q->orWhere('id', $id)))
                ->orderBy('sort')->pluck('name', 'id')->all(),
            'districts' => $this->districtOptions(),
            'specimens' => collect(HomeContent::photos())->keys()->mapWithKeys(fn ($k) => [$k => Str::headline($k)])->all(),
            'can' => ['update' => $user->can('minerals.update'), 'create' => $user->can('minerals.create'), 'delete' => $user->can('minerals.delete')],
        ]);
    }

    private function mineral(): Mineral
    {
        return Mineral::where('slug', $this->slug)->firstOrFail();
    }

    private function loadForm(): void
    {
        $m = $this->creating ? null : Mineral::where('slug', $this->slug)->first();

        $this->form = [
            'name' => $m->name ?? '',
            'formula' => $m->formula ?? '',
            'mineral_group_id' => $m?->mineral_group_id ? (string) $m->mineral_group_id : '',
            'districts' => $m ? $m->districts()->pluck('districts.id')->map(fn ($id) => (string) $id)->all() : [],
            'resource' => $m->resource ?? '',
            'stage' => $m->stage ?? 'exploration',
            'summary' => $m->summary ?? '',
            'source' => $m->source ?? '',
            'specimen' => $m->specimen ?? '',
            'published' => $m->published ?? true,
        ];
    }

    /** Districts to pick from, as id => name (FR-22: never free text). @return array<int, string> */
    private function districtOptions(): array
    {
        return District::orderBy('name')->pluck('name', 'id')->all();
    }

    private function rules(Mineral $mineral): array
    {
        return [
            'form.name' => ['required', 'string', 'max:100', Rule::unique('minerals', 'name')->ignore($mineral->id)],
            'form.formula' => ['nullable', 'string', 'max:60'],
            'form.mineral_group_id' => ['required', Rule::exists('mineral_groups', 'id')->where(fn ($q) => $q->where('hidden', false)->when($mineral->mineral_group_id, fn ($q, $id) => $q->orWhere('id', $id)))],
            'form.districts' => ['array', 'max:200'],
            'form.districts.*' => ['integer', Rule::exists('districts', 'id')],
            'form.resource' => ['nullable', 'string', 'max:255'],
            'form.stage' => ['required', Rule::in(array_keys(Mineral::STAGES))],
            'form.summary' => ['nullable', 'string', 'max:5000'],
            // FR-21: a stated resource someone sets or changes must say where it comes from. Seeded figures wait for the content spreadsheet (P0-19).
            'form.source' => ['nullable', Rule::requiredIf(fn () => trim((string) ($this->form['resource'] ?? '')) !== '' && trim((string) ($this->form['resource'] ?? '')) !== trim((string) $mineral->resource)), 'string', 'max:500'],
            'form.specimen' => ['nullable', Rule::in(array_keys(HomeContent::photos()))],
            'form.published' => ['boolean'],
        ];
    }

    private function attributes(): array
    {
        return ['form.name' => 'name', 'form.mineral_group_id' => 'group', 'form.districts.*' => 'district', 'form.resource' => __('stated resource'), 'form.source' => 'source'];
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug(Str::before($name, ' (')) ?: 'mineral';
        $slug = $base;
        for ($i = 2; Mineral::where('slug', $slug)->exists(); $i++) {
            $slug = "$base-$i";
        }

        return $slug;
    }
}
