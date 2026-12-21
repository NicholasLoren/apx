<?php

namespace App\Livewire\Dashboard;

use App\Enums\Permission;
use App\Enums\Region;
use App\Models\District;
use App\Support\Auditor;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Settings → Districts (FR-120). Districts come from the official list
 * (FR-22); admins correct a name, region, address (slug) or map point here.
 * Which minerals are recorded in each district is set in Atlas content.
 */
class Districts extends Component
{
    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'district', except: null)]
    #[Locked]
    public ?int $editing = null;

    public array $form = [];

    public function mount(): void
    {
        abort_unless(auth()->user()->can(Permission::SettingsLists->value), 403);
        if ($this->editing && ! District::whereKey($this->editing)->exists()) {
            $this->editing = null;
        }
        $this->loadForm();
    }

    public function open(int $id): void
    {
        $this->editing = District::findOrFail($id)->id;
        $this->resetValidation();
        $this->loadForm();
    }

    public function save(Auditor $auditor): void
    {
        abort_unless(auth()->user()->can(Permission::SettingsLists->value), 403);
        $district = District::findOrFail($this->editing);
        $data = $this->validate([
            'form.name' => ['required', 'string', 'min:2', 'max:80'],
            'form.slug' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('districts', 'slug')->ignore($district->id)],
            'form.region' => ['required', Rule::enum(Region::class)],
            'form.latitude' => ['nullable', 'numeric', 'between:-1.6,4.3'],
            'form.longitude' => ['nullable', 'numeric', 'between:29.5,35.1'],
        ], [
            'form.slug.regex' => 'Use lower-case letters, numbers and single hyphens, like fort-portal.',
            'form.slug.unique' => __('Another district uses this address.'),
            'form.latitude.between' => __('Enter a latitude inside Uganda, between -1.6 and 4.3.'),
            'form.longitude.between' => __('Enter a longitude inside Uganda, between 29.5 and 35.1.'),
        ], ['form.name' => 'name', 'form.slug' => 'address', 'form.region' => 'region'])['form'];

        $district->fill([
            'name' => trim($data['name']), 'slug' => $data['slug'], 'region' => $data['region'],
            'latitude' => $data['latitude'] === '' ? null : $data['latitude'], 'longitude' => $data['longitude'] === '' ? null : $data['longitude'],
        ]);
        $changed = $district->getDirty();
        $before = array_intersect_key($district->getOriginal(), $changed);
        $district->save();
        $auditor->record('district.updated', $district, ['before' => array_map(fn ($v) => $v instanceof \BackedEnum ? $v->value : $v, $before), 'after' => $changed]);
        $this->loadForm();
        $this->dispatch('toast', message: $changed ? __('Saved. The district page shows it now.') : __('Nothing changed.'));
    }

    public function render()
    {
        return view('livewire.dashboard.districts', [
            'districts' => District::query()->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
                ->withCount('minerals')->orderBy('name')->get(['id', 'name', 'slug', 'region']),
            'district' => $this->editing ? District::withCount('minerals')->find($this->editing) : null,
        ]);
    }

    private function loadForm(): void
    {
        $d = $this->editing ? District::find($this->editing) : null;
        $this->form = ['name' => $d->name ?? '', 'slug' => $d->slug ?? '', 'region' => $d?->region?->value ?? '', 'latitude' => (string) ($d->latitude ?? ''), 'longitude' => (string) ($d->longitude ?? '')];
    }
}
