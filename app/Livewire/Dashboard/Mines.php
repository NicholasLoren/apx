<?php

namespace App\Livewire\Dashboard;

use App\Models\District;
use App\Models\Listing;
use App\Models\Mine;
use App\Models\Mineral;
use App\Support\Auditor;
use App\Support\Network\Mines as MinesService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Dashboard → Mines register (FR-47). Staff add mines whose owners agreed to be
 * listed, record that consent, choose what shows, and link listings.
 */
class Mines extends Component
{
    #[Url(except: 'all')]
    public string $show = 'all';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'mine', except: null)]
    #[Locked]
    public ?int $editing = null;

    #[Locked]
    public bool $creating = false;

    public array $form = [];

    /** @var list<string> */
    public array $linked = [];

    public string $withdrawNote = '';

    public function mount(): void
    {
        $this->authorize('mines.browse');
        if ($this->editing && ! Mine::whereKey($this->editing)->exists()) {
            $this->editing = null;
        }
        $this->loadForm();
    }

    public function open(int $id): void
    {
        $this->authorize('mines.view');
        $this->editing = Mine::findOrFail($id)->id;
        $this->creating = false;
        $this->resetValidation();
        $this->loadForm();
    }

    public function create(): void
    {
        $this->authorize('mines.create');
        $this->editing = null;
        $this->creating = true;
        $this->resetValidation();
        $this->loadForm();
    }

    public function close(): void
    {
        $this->editing = null;
        $this->creating = false;
        $this->resetValidation();
    }

    public function save(Auditor $auditor): void
    {
        $this->authorize($this->creating ? 'mines.create' : 'mines.update');
        $mine = $this->creating ? new Mine(['created_by' => auth()->id()]) : $this->mine();
        $data = $this->validate([
            'form.name' => ['required', 'string', 'min:3', 'max:160'],
            'form.district_id' => ['nullable', 'integer', Rule::exists('districts', 'id')],
            'form.locality' => ['nullable', 'string', 'max:160'],
            'form.summary' => ['nullable', 'string', 'max:2000'],
            'form.operator' => ['nullable', 'string', 'max:160'],
            'form.show_operator' => ['boolean'],
            'form.latitude' => ['nullable', 'numeric', 'between:-1.6,4.3'], // Uganda
            'form.longitude' => ['nullable', 'numeric', 'between:29.5,35.1'],
            'form.show_coordinates' => ['boolean'],
            'form.consent_by' => ['nullable', 'string', 'max:160'],
            'form.consent_role' => ['nullable', 'string', 'max:120'],
            'form.consent_on' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'form.consent_method' => ['nullable', Rule::in(array_keys(Mine::METHODS))],
            'form.consent_note' => ['nullable', 'string', 'max:1000'],
            'form.minerals' => ['array', 'max:20'],
            'form.minerals.*' => ['integer', Rule::exists('minerals', 'id')],
        ], [
            'form.latitude.between' => __('Enter a latitude inside Uganda, between -1.6 and 4.3.'),
            'form.longitude.between' => __('Enter a longitude inside Uganda, between 29.5 and 35.1.'),
            'form.consent_on.before_or_equal' => __('The consent date cannot be in the future.'),
        ], ['form.name' => 'name', 'form.consent_by' => __('who agreed'), 'form.consent_on' => 'date', 'form.consent_method' => 'how'])['form'];

        if ($data['show_coordinates'] && ($data['latitude'] === null || $data['latitude'] === '' || $data['longitude'] === null || $data['longitude'] === '')) {
            $this->addError('form.latitude', __('Enter both coordinates, or untick showing them.'));

            return;
        }
        $blank = fn ($v) => is_string($v) && trim($v) === '' ? null : (is_string($v) ? trim($v) : $v);
        $mine->fill([
            'name' => trim($data['name']), 'district_id' => $data['district_id'] ?: null, 'locality' => $blank($data['locality']), 'summary' => $blank($data['summary']),
            'operator' => $blank($data['operator']), 'show_operator' => (bool) $data['show_operator'],
            'latitude' => $blank($data['latitude']), 'longitude' => $blank($data['longitude']), 'show_coordinates' => (bool) $data['show_coordinates'],
            'consent_by' => $blank($data['consent_by']), 'consent_role' => $blank($data['consent_role']), 'consent_on' => $blank($data['consent_on']),
            'consent_method' => $blank($data['consent_method']), 'consent_note' => $blank($data['consent_note']), 'updated_by' => auth()->id(),
        ]);
        if ($mine->isDirty('consent_on') && $mine->consent_on) {
            $mine->consent_withdrawn_at = null; // a fresh consent
        }
        $changed = array_keys($mine->getDirty());
        $mine->save();
        $mine->minerals()->sync(array_map('intval', $data['minerals']));
        if ($mine->isPublic() && ! $mine->hasConsent()) {
            $mine->update(['published_at' => null]);
        }
        $auditor->record($this->creating ? 'mine.created' : 'mine.updated', $mine, ['name' => $mine->name, 'fields' => array_values(array_diff($changed, ['updated_by', 'created_by']))]);
        $this->creating = false;
        $this->editing = $mine->id;
        $this->loadForm();
        $this->dispatch('toast', message: $mine->isPublic() ? __('Changes are live.') : __('Saved. Not public yet.'));
    }

    public function publish(MinesService $mines): void
    {
        $this->authorize('mines.update');
        $mines->publish(auth()->user(), $this->mine());
        $this->dispatch('toast', message: __('Published in the mines register.'));
    }

    public function unpublish(MinesService $mines): void
    {
        $mines->unpublish(auth()->user(), $this->mine());
        $this->dispatch('toast', message: __('Taken off the register.'));
    }

    public function withdrawConsent(MinesService $mines): void
    {
        $mines->withdrawConsent(auth()->user(), $this->mine(), $this->withdrawNote);
        $this->reset('withdrawNote');
        $this->loadForm();
        $this->dispatch('toast', message: __('Consent withdrawn. The mine is off the register and its coordinates are cleared.'));
    }

    public function saveLinks(MinesService $mines): void
    {
        $mines->linkListings(auth()->user(), $this->mine(), array_map('intval', $this->linked));
        $this->dispatch('toast', message: __('Listings linked.'));
    }

    public function delete(Auditor $auditor): void
    {
        $this->authorize('mines.delete');
        $mine = $this->mine();
        $auditor->record('mine.deleted', $mine, ['name' => $mine->name]);
        Listing::where('mine_id', $mine->id)->update(['mine_id' => null]);
        $mine->delete();
        $this->close();
        $this->dispatch('toast', message: __('Mine removed.'));
    }

    public function render()
    {
        $user = auth()->user();
        $mine = $this->editing ? Mine::with('district:id,name')->find($this->editing) : null;

        return view('livewire.dashboard.mines', [
            'mines' => Mine::query()
                ->when($this->show === 'public', fn ($q) => $q->published(), fn ($q) => $q->when($this->show === 'hidden', fn ($q) => $q->where(fn ($q) => $q->whereNull('published_at')->orWhereNotNull('consent_withdrawn_at'))))
                ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
                ->with('district:id,name')->orderBy('name')->limit(300)->get(),
            'mine' => $mine,
            'districts' => District::orderBy('name')->pluck('name', 'id')->all(),
            'minerals' => Mineral::orderBy('sort')->orderBy('name')->pluck('name', 'id')->all(),
            'candidates' => $mine?->district_id ? Listing::where(fn ($q) => $q->where('district_id', $mine->district_id)->orWhere('mine_id', $mine->id))
                ->whereNotNull('published_at')->orderBy('title')->limit(100)->get(['id', 'title', 'slug', 'mine_id']) : collect(),
            'can' => ['create' => $user->can('mines.create'), 'update' => $user->can('mines.update'), 'delete' => $user->can('mines.delete')],
        ]);
    }

    private function mine(): Mine
    {
        return Mine::findOrFail($this->editing);
    }

    private function loadForm(): void
    {
        $m = $this->editing ? Mine::with('minerals:id')->find($this->editing) : null;
        $this->form = [
            'name' => $m->name ?? '', 'district_id' => $m->district_id ?? '', 'locality' => $m->locality ?? '', 'summary' => $m->summary ?? '',
            'operator' => $m->operator ?? '', 'show_operator' => (bool) ($m->show_operator ?? false),
            'latitude' => $m?->latitude ?? '', 'longitude' => $m?->longitude ?? '', 'show_coordinates' => (bool) ($m->show_coordinates ?? false),
            'consent_by' => $m->consent_by ?? '', 'consent_role' => $m->consent_role ?? '', 'consent_on' => $m?->consent_on?->toDateString() ?? '',
            'consent_method' => $m->consent_method ?? '', 'consent_note' => $m->consent_note ?? '',
            'minerals' => $m ? $m->minerals->pluck('id')->map(fn ($id) => (string) $id)->all() : [],
        ];
        $this->linked = $m ? Listing::where('mine_id', $m->id)->pluck('id')->map(fn ($id) => (string) $id)->all() : [];
    }
}
