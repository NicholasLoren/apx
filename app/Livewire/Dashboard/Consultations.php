<?php

namespace App\Livewire\Dashboard;

use App\Enums\ConsultationStatus;
use App\Enums\Scope;
use App\Livewire\Concerns\WithDataTable;
use App\Livewire\Concerns\WorksOnConsultations;
use App\Models\Consultation;
use App\Models\User;
use App\Support\Auditor;
use App\Support\Format;
use App\Support\Lists\Lists;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Consultations (FR-61). The team works the queue: status, owner, booked time
 * and notes, all audited. People with an own-scope grant see their requests
 * and the booked time, read only.
 */
class Consultations extends Component
{
    use WithDataTable;
    use WorksOnConsultations;

    #[Url(except: 'all')]
    public string $status = 'all';

    /** @var list<string> service keys */
    #[Url(as: 'service', except: [])]
    public array $services = [];

    /** @var list<string> owner ids, or 'none' for unassigned */
    #[Url(as: 'owner', except: [])]
    public array $ownerFilter = [];

    #[Url(as: 'c', except: null)]
    public ?int $viewing = null;

    /** The "Assign to…" dialog for the selected rows is open. */
    public ?bool $assigning = false;

    public string $assignTo = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->grant('consultations.browse'), 403);
        if ($this->viewing) {
            $this->updatedViewing();
        }
    }

    protected function sortable(): array
    {
        return ['created_at', 'name', 'status'];
    }

    public function updated(string $property): void
    {
        if (in_array(strtok($property, '.'), ['status', 'services', 'ownerFilter'], true)) {
            $this->filtersChanged();
        }
    }

    public function clearFilters(): void
    {
        [$this->search, $this->services, $this->ownerFilter] = ['', [], []];
        $this->filtersChanged();
    }

    /** Move the selected consultations the user may delete to the trash. */
    public function trashSelected(Auditor $auditor): void
    {
        $user = auth()->user();
        abort_unless($user->grant('consultations.delete'), 403);

        $moved = [];
        foreach (Consultation::whereKey($this->selectedIds())->get() as $c) {
            if ($user->mayOn('consultations.delete', $c)) {
                $c->delete();
                $auditor->record('consultation.trashed', $c);
                $moved[] = $c->id;
            }
        }
        $this->selected = [];
        $this->toast((count($moved) === 1 ? __('1 consultation') : count($moved).' consultations').__(' moved to the trash.'), $moved);
    }

    protected function restoreTrashed(array $ids): int
    {
        $n = 0;
        foreach (Consultation::onlyTrashed()->whereKey($ids)->get() as $c) {
            if (auth()->user()->mayOn('consultations.delete', $c)) {
                $c->restore();
                app(Auditor::class)->record('consultation.restored', $c);
                $n++;
            }
        }

        return $n;
    }

    protected function matching(): Builder
    {
        return $this->filtered();
    }

    public function assignSelected(Auditor $auditor): void
    {
        $user = auth()->user();
        abort_unless($user->grant('consultations.update') === Scope::All && $user->isTeamMember(), 403);
        $this->validate(['assignTo' => ['required', Rule::in($this->teamIds()->map(fn ($id) => (string) $id)->all())]], ['assignTo.required' => __('Choose who takes them.')]);

        $n = 0;
        foreach (Consultation::whereKey($this->selectedIds())->get() as $c) {
            $this->changeConsultation($c, ['assigned_to' => (int) $this->assignTo], $auditor);
            $n++;
        }
        $name = User::find((int) $this->assignTo)?->name;
        [$this->assigning, $this->assignTo, $this->selected] = [false, '', []];
        $this->toast(($n === 1 ? __('1 consultation') : __(':n consultations', ['n' => $n])).__(' assigned to :name.', ['name' => $name]));
    }

    public function updatedViewing(): void
    {
        $this->fillForm($this->viewing ? $this->consultation($this->viewing, 'consultations.view') : null);
    }

    public function save(Auditor $auditor): void
    {
        $c = $this->consultation((int) $this->viewing, 'consultations.update');
        $this->saveForm($c, $auditor);
        $this->toast(__('Consultation #:id saved.', ['id' => $c->id]));
        $this->viewing = null;
    }

    public function trash(int $id, Auditor $auditor): void
    {
        $c = $this->consultation($id, 'consultations.delete');
        $c->delete();
        $auditor->record('consultation.trashed', $c);
        $this->viewing = null;
        $this->selected = array_values(array_diff($this->selectedIds(), [$id]));
        $this->toast(__('Consultation #:id moved to the trash.', ['id' => $c->id]), [$c->id]);
    }

    protected function exportPermission(): string
    {
        return 'consultations.export';
    }

    protected function exportName(): string
    {
        return 'consultations';
    }

    protected function exportQuery(): Builder
    {
        return $this->applySort($this->query(), 'created_at');
    }

    protected function exportColumns(): array
    {
        $team = auth()->user()->isTeamMember();

        return array_filter([
            'ref' => ['ID', fn ($c) => $c->id],
            'received' => [__('Received (').Format::zone().')', fn ($c) => $c->created_at->timezone(setting('formats.timezone'))->toDateTimeString()],
            'name' => [__('Name'), fn ($c) => $c->name],
            'email' => [__('Email'), fn ($c) => $c->email],
            'service' => [__('Service'), fn ($c) => $c->serviceLabel()],
            'status' => [__('Status'), fn ($c) => $c->status->label()],
            'owner' => $team ? [__('Owner'), fn ($c) => $c->assignee?->name] : [__('Booked for (').Format::zone().')', fn ($c) => $c->booked_for?->timezone(setting('formats.timezone'))->toDateTimeString()],
            'booked' => $team ? [__('Booked for (').Format::zone().')', fn ($c) => $c->booked_for?->timezone(setting('formats.timezone'))->toDateTimeString(), false] : null,
            'expert' => [__('Professional'), fn ($c) => $c->expertLabel(), false],
            'preferred' => [__('Preferred time (').Format::zone().')', fn ($c) => $c->preferred_at?->timezone(setting('formats.timezone'))->toDateTimeString(), false],
            'meeting' => [__('Meeting'), fn ($c) => $c->meeting(), false],
            'details' => [__('Details'), fn ($c) => $c->details, false],
        ]);
    }

    /** Rows the user may see with the search, the tab and every filter except the one named. */
    private function filtered(?string $except = null): Builder
    {
        $user = auth()->user();
        $term = $this->term();
        $owners = array_values(array_filter($this->ownerFilter, fn ($o) => $o === 'none' || ctype_digit((string) $o)));

        return Consultation::query()
            ->when($user->grant('consultations.browse') === Scope::Own, fn ($q) => $q->where('user_id', $user->id))
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")->orWhere('details', 'like', "%{$term}%")))
            ->when($this->status === 'open', fn ($q) => $q->whereIn('status', ['new', 'qualified', 'booked']))
            ->when($this->status === 'mine', fn ($q) => $q->where('assigned_to', $user->id))
            ->when($this->status === 'unassigned', fn ($q) => $q->whereIn('status', ['new', 'qualified', 'booked'])->whereNull('assigned_to'))
            ->when(ConsultationStatus::tryFrom($this->status), fn ($q, $s) => $q->where('status', $s->value))
            ->when($except !== 'services' && $this->services, fn ($q) => $q->whereIn('service', $this->services))
            ->when($except !== 'owners' && $owners, fn ($q) => $q->where(fn ($w) => $w
                ->whereIn('assigned_to', array_map('intval', array_diff($owners, ['none'])))
                ->when(in_array('none', $owners, true), fn ($w) => $w->orWhereNull('assigned_to'))));
    }

    private function query(): Builder
    {
        return $this->filtered()->with('assignee:id,name', 'district:id,name');
    }

    public function render()
    {
        $user = auth()->user();
        $team = $user->grant('consultations.browse') === Scope::All;
        $base = Consultation::query()->when(! $team, fn ($q) => $q->where('user_id', $user->id));

        $tabs = ['all' => __('All'), 'open' => __('Open')] + ($team ? ['mine' => __('Assigned to me'), 'unassigned' => __('Unassigned')] : [])
            + collect(ConsultationStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all();
        $counts = [
            'all' => (clone $base)->count(),
            'open' => (clone $base)->whereIn('status', ['new', 'qualified', 'booked'])->count(),
            'new' => (clone $base)->where('status', 'new')->count(),
        ] + ($team ? [
            'mine' => (clone $base)->where('assigned_to', $user->id)->whereIn('status', ['new', 'qualified', 'booked'])->count(),
            'unassigned' => (clone $base)->whereNull('assigned_to')->whereIn('status', ['new', 'qualified', 'booked'])->count(),
        ] : []);

        $serviceCounts = $this->facet($this->filtered('services'), 'service');
        $ownerCounts = $team ? $this->facet($this->filtered('owners'), 'assigned_to') : [];
        $ownerNames = $team ? User::whereIn('id', array_filter(array_keys($ownerCounts)))->orderBy('name')->pluck('name', 'id') : collect();

        return view('livewire.dashboard.consultations', [
            'team' => $team,
            'serviceFacet' => collect(Lists::names('services'))->map(fn ($label, $key) => [$key, $label, $serviceCounts[$key] ?? 0])->values()->all(),
            'ownerFacet' => $team ? array_merge(
                [['none', __('Unassigned'), $ownerCounts[''] ?? 0]],
                $ownerNames->map(fn ($name, $id) => [(string) $id, $name, $ownerCounts[(string) $id] ?? 0])->values()->all(),
            ) : [],
            'trashed' => $user->grant('consultations.restore')
                ? Consultation::onlyTrashed()->when($user->grant('consultations.restore') === Scope::Own, fn ($q) => $q->where('user_id', $user->id))->count()
                : null,
            'tabs' => $tabs,
            'counts' => array_filter($counts),
            'rows' => $this->applySort($this->query(), 'created_at')->paginate($this->perPage),
            // The id comes from the URL: only show a record the user may view.
            'viewed' => ($v = $this->viewing ? Consultation::with('assignee', 'user', 'district:id,name')->find($this->viewing) : null) && $user->mayOn('consultations.view', $v) ? $v : null,
            'owners' => $team ? User::whereIn('id', $this->teamIds())->orderBy('name')->pluck('name', 'id') : collect(),
            'can' => [
                'update' => (bool) $user->grant('consultations.update'),
                'delete' => (bool) $user->grant('consultations.delete'),
                'export' => (bool) $user->grant('consultations.export'),
                'assign' => $user->grant('consultations.update') === Scope::All && $user->isTeamMember(),
            ],
        ]);
    }
}
