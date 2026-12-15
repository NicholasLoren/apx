<?php

namespace App\Livewire\Dashboard;

use App\Enums\ConsultationStatus;
use App\Enums\Scope;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Consultation;
use App\Models\User;
use App\Support\Auditor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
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

    #[Url(except: 'open')]
    public string $status = 'open';

    /** @var list<string> service keys */
    #[Url(as: 'service', except: [])]
    public array $services = [];

    /** @var list<string> owner ids, or 'none' for unassigned */
    #[Url(as: 'owner', except: [])]
    public array $ownerFilter = [];

    #[Url(as: 'c', except: null)]
    public ?int $viewing = null;

    public array $form = ['status' => 'new', 'assigned_to' => '', 'booked_for' => '', 'notes' => ''];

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
        $this->toast((count($moved) === 1 ? '1 consultation' : count($moved).' consultations').' moved to the trash.', $moved);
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

    /** Take a consultation: the team member becomes its owner. */
    public function assignToMe(int $id, Auditor $auditor): void
    {
        $c = $this->record($id, 'consultations.update');
        abort_unless(auth()->user()->isTeamMember(), 403);
        $this->change($c, ['assigned_to' => auth()->id()], $auditor);
        $this->toast("#{$c->id} is now yours.");
    }

    /** Quick status step from the row menu: New → Qualified, Booked → Completed. */
    public function advance(int $id, Auditor $auditor): void
    {
        $c = $this->record($id, 'consultations.update');
        abort_unless(auth()->user()->isTeamMember(), 403);
        $next = self::NEXT[$c->status->value] ?? null;
        abort_if($next === null, 422);
        $this->change($c, ['status' => $next], $auditor);
        $this->toast("#{$c->id} marked as ".ConsultationStatus::from($next)->label().'.');
    }

    /** Statuses the row menu can move to in one step; booking needs a time, so it opens the form. */
    public const NEXT = ['new' => 'qualified', 'booked' => 'completed'];

    public function assignSelected(Auditor $auditor): void
    {
        $user = auth()->user();
        abort_unless($user->grant('consultations.update') === Scope::All && $user->isTeamMember(), 403);
        $this->validate(['assignTo' => ['required', Rule::in($this->teamIds()->map(fn ($id) => (string) $id)->all())]], ['assignTo.required' => 'Choose who takes them.']);

        $n = 0;
        foreach (Consultation::whereKey($this->selectedIds())->get() as $c) {
            $this->change($c, ['assigned_to' => (int) $this->assignTo], $auditor);
            $n++;
        }
        $name = User::find((int) $this->assignTo)?->name;
        [$this->assigning, $this->assignTo, $this->selected] = [false, '', []];
        $this->toast(($n === 1 ? '1 consultation' : "{$n} consultations")." assigned to {$name}.");
    }

    /** Save a change and audit what moved, the same way the form does. */
    private function change(Consultation $c, array $values, Auditor $auditor): void
    {
        $before = array_intersect_key(['status' => $c->status->value, 'assigned_to' => $c->assigned_to], $values);
        $c->forceFill($values)->save();
        $after = array_intersect_key(['status' => $c->status->value, 'assigned_to' => $c->assigned_to], $values);
        if ($before != $after) {
            $auditor->record('consultation.updated', $c, ['from' => $before, 'to' => $after]);
        }
    }

    public function updatedViewing(): void
    {
        $c = $this->viewing ? $this->record($this->viewing, 'consultations.view') : null;
        $this->form = [
            'status' => $c?->status->value ?? 'new',
            'assigned_to' => (string) ($c?->assigned_to ?? ''),
            'booked_for' => $c?->booked_for?->timezone('Africa/Kampala')->format('Y-m-d\TH:i') ?? '',
            'notes' => (string) ($c?->notes ?? ''),
        ];
        $this->resetValidation();
    }

    private function record(int $id, string $permission): Consultation
    {
        $c = Consultation::findOrFail($id);
        abort_unless(auth()->user()->mayOn($permission, $c), 403);

        return $c;
    }

    public function save(Auditor $auditor): void
    {
        $c = $this->record((int) $this->viewing, 'consultations.update');
        $team = $this->teamIds();

        $data = $this->validate([
            'form.status' => ['required', Rule::enum(ConsultationStatus::class)],
            'form.assigned_to' => ['nullable', Rule::in($team->map(fn ($id) => (string) $id)->all())],
            'form.booked_for' => ['nullable', 'date', Rule::requiredIf(fn () => $this->form['status'] === ConsultationStatus::Booked->value)],
            'form.notes' => ['nullable', 'string', 'max:5000'],
        ], ['form.booked_for.required' => 'Add the booked time: the client sees it.'])['form'];

        $before = ['status' => $c->status->value, 'assigned_to' => $c->assigned_to, 'booked_for' => $c->booked_for?->toIso8601String()];
        $c->forceFill([
            'status' => $data['status'],
            'assigned_to' => $data['assigned_to'] ?: null,
            'booked_for' => $data['booked_for'] ? Carbon::parse($data['booked_for'], 'Africa/Kampala')->utc() : null,
            'notes' => $data['notes'] ?: null,
        ])->save();
        $after = ['status' => $c->status->value, 'assigned_to' => $c->assigned_to, 'booked_for' => $c->booked_for?->toIso8601String()];

        $auditor->record('consultation.updated', $c, array_filter(['from' => array_diff_assoc($before, $after), 'to' => array_diff_assoc($after, $before)]));
        $this->toast("Consultation #{$c->id} saved.");
        $this->viewing = null;
    }

    /** @return Collection<int, int> people who can own a consultation */
    private function teamIds()
    {
        return User::permission('team.member')->pluck('id')->merge(User::role('super-admin')->pluck('id'))->unique();
    }

    public function trash(int $id, Auditor $auditor): void
    {
        $c = $this->record($id, 'consultations.delete');
        $c->delete();
        $auditor->record('consultation.trashed', $c);
        $this->viewing = null;
        $this->selected = array_values(array_diff($this->selectedIds(), [$id]));
        $this->toast("Consultation #{$c->id} moved to the trash.", [$c->id]);
    }

    public function export()
    {
        abort_unless(auth()->user()->grant('consultations.export'), 403);

        return $this->csv($this->query()->when($this->selectedIds(), fn ($q, $ids) => $q->whereKey($ids)), 'consultations', [
            'ID' => fn ($c) => $c->id,
            'Received' => fn ($c) => $c->created_at->toDateTimeString(),
            'Name' => fn ($c) => $c->name,
            'Email' => fn ($c) => $c->email,
            'Service' => fn ($c) => $c->serviceLabel(),
            'Status' => fn ($c) => $c->status->label(),
            'Owner' => fn ($c) => $c->assignee?->name,
            'Booked for' => fn ($c) => $c->booked_for?->timezone('Africa/Kampala')->toDateTimeString(),
            'Details' => fn ($c) => $c->details,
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
        return $this->filtered()->with('assignee:id,name');
    }

    public function render()
    {
        $user = auth()->user();
        $team = $user->grant('consultations.browse') === Scope::All;
        $base = Consultation::query()->when(! $team, fn ($q) => $q->where('user_id', $user->id));

        $tabs = ['open' => 'Open'] + ($team ? ['mine' => 'Assigned to me', 'unassigned' => 'Unassigned'] : [])
            + collect(ConsultationStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all() + ['all' => 'All'];
        $counts = [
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
            'serviceFacet' => collect(Consultation::SERVICES)->map(fn ($label, $key) => [$key, $label, $serviceCounts[$key] ?? 0])->values()->all(),
            'ownerFacet' => $team ? array_merge(
                [['none', 'Unassigned', $ownerCounts[''] ?? 0]],
                $ownerNames->map(fn ($name, $id) => [(string) $id, $name, $ownerCounts[(string) $id] ?? 0])->values()->all(),
            ) : [],
            'trashed' => $user->grant('consultations.restore')
                ? Consultation::onlyTrashed()->when($user->grant('consultations.restore') === Scope::Own, fn ($q) => $q->where('user_id', $user->id))->count()
                : null,
            'tabs' => $tabs,
            'counts' => array_filter($counts),
            'rows' => $this->applySort($this->query(), 'created_at')->paginate($this->perPage),
            // The id comes from the URL: only show a record the user may view.
            'viewed' => ($v = $this->viewing ? Consultation::with('assignee', 'user')->find($this->viewing) : null) && $user->mayOn('consultations.view', $v) ? $v : null,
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
