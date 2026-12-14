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

    #[Url(as: 'c', except: null)]
    public ?int $viewing = null;

    public array $form = ['status' => 'new', 'assigned_to' => '', 'booked_for' => '', 'notes' => ''];

    public ?string $notice = null;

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

    public function updatedStatus(): void
    {
        $this->resetPage();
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
        $this->notice = "Consultation #{$c->id} saved.";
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
        $this->notice = "Consultation #{$c->id} moved to the trash.";
    }

    public function export()
    {
        abort_unless(auth()->user()->grant('consultations.export'), 403);

        return $this->csv($this->query(), 'consultations', [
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

    private function query(): Builder
    {
        $user = auth()->user();
        $term = $this->term();

        return Consultation::query()->with('assignee:id,name')
            ->when($user->grant('consultations.browse') === Scope::Own, fn ($q) => $q->where('user_id', $user->id))
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")->orWhere('details', 'like', "%{$term}%")))
            ->when($this->status === 'open', fn ($q) => $q->whereIn('status', ['new', 'qualified', 'booked']))
            ->when($this->status === 'mine', fn ($q) => $q->where('assigned_to', $user->id))
            ->when(ConsultationStatus::tryFrom($this->status), fn ($q, $s) => $q->where('status', $s->value));
    }

    public function render()
    {
        $user = auth()->user();
        $team = $user->grant('consultations.browse') === Scope::All;
        $base = Consultation::query()->when(! $team, fn ($q) => $q->where('user_id', $user->id));

        $tabs = ['open' => 'Open'] + ($team ? ['mine' => 'Assigned to me'] : [])
            + collect(ConsultationStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all() + ['all' => 'All'];
        $counts = [
            'open' => (clone $base)->whereIn('status', ['new', 'qualified', 'booked'])->count(),
            'new' => (clone $base)->where('status', 'new')->count(),
        ] + ($team ? ['mine' => (clone $base)->where('assigned_to', $user->id)->whereIn('status', ['new', 'qualified', 'booked'])->count()] : []);

        return view('livewire.dashboard.consultations', [
            'team' => $team,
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
            ],
        ]);
    }
}
