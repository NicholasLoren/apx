<?php

namespace App\Livewire\Dashboard;

use App\Enums\Role;
use App\Livewire\Concerns\WithDataTable;
use App\Models\User;
use App\Support\UserAdmin;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Users (T-12): search, filter, quick view, change roles, suspend, move to trash, export. */
class Users extends Component
{
    use WithDataTable;

    /** @var list<string> role filter */
    #[Url(as: 'role', except: [])]
    public array $roleFilter = [];

    /** View tab: '' (all), active, unverified or suspended. */
    #[Url(except: '')]
    public string $status = '';

    /** User open in the quick view. */
    #[Url(as: 'user', except: null)]
    public ?int $viewing = null;

    /**
     * User whose roles are being edited. Not #[Locked]: the modal clears it on
     * close. saveRoles() re-authorizes against this user on every call.
     */
    public ?int $editing = null;

    /** @var list<string> */
    public array $roles = [];

    public ?string $notice = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('users.browse'), 403);
    }

    protected function sortable(): array
    {
        return ['name', 'email', 'created_at', 'last_seen_at'];
    }

    public function updated(string $property): void
    {
        if (in_array(strtok($property, '.'), ['roleFilter', 'status'], true)) {
            $this->filtersChanged();
        }
    }

    public function clearFilters(): void
    {
        [$this->search, $this->roleFilter] = ['', []];
        $this->filtersChanged();
    }

    /** Move the selected people this admin may manage to the trash. */
    public function trashSelected(UserAdmin $admin): void
    {
        $actor = auth()->user();
        abort_unless($actor->can('users.delete'), 403);

        $moved = 0;
        foreach (User::whereKey($this->selectedIds())->get() as $user) {
            if (UserAdmin::mayManage($actor, $user)) {
                $admin->trash($actor, $user);
                $moved++;
            }
        }
        $skipped = count($this->selectedIds()) - $moved;
        $this->selected = [];
        $this->notice = ($moved === 1 ? '1 person' : "{$moved} people").' moved to the trash.'
            .($skipped ? " {$skipped} you may not manage stayed." : '').' Restore within 30 days from Trash.';
    }

    public function editRoles(int $id): void
    {
        $user = User::findOrFail($id);
        abort_unless(auth()->user()->can('users.update') && UserAdmin::mayManage(auth()->user(), $user), 403);
        $this->editing = $user->id;
        $this->roles = $user->getRoleNames()->all();
        $this->resetValidation();
    }

    public function cancelRoles(): void
    {
        $this->editing = null;
    }

    public function saveRoles(UserAdmin $admin): void
    {
        $user = User::findOrFail($this->editing);
        $this->validate(['roles' => ['array'], 'roles.*' => ['string', 'in:'.implode(',', array_column(Role::cases(), 'value'))]]);
        $admin->setRoles(auth()->user(), $user, $this->roles);
        $this->editing = null;
        $this->notice = "Roles of {$user->name} updated.";
    }

    public function suspend(int $id, bool $suspend, UserAdmin $admin): void
    {
        $user = User::findOrFail($id);
        $admin->suspend(auth()->user(), $user, $suspend);
        $this->notice = $suspend ? "{$user->name} is suspended and signed out everywhere." : "{$user->name} can sign in again.";
    }

    public function trash(int $id, UserAdmin $admin): void
    {
        $user = User::findOrFail($id);
        $admin->trash(auth()->user(), $user);
        $this->viewing = null;
        $this->notice = "{$user->name} moved to the trash. Restore within 30 days from Trash.";
    }

    public function export()
    {
        abort_unless(auth()->user()->can('users.export'), 403);

        return $this->csv($this->query()->when($this->selectedIds(), fn ($q, $ids) => $q->whereKey($ids)), 'users', [
            'ID' => fn ($u) => $u->id,
            'Name' => fn ($u) => $u->name,
            'Email' => fn ($u) => $u->email,
            'Roles' => fn ($u) => $u->getRoleNames()->implode(', '),
            'Status' => fn ($u) => $this->statusOf($u),
            'Joined' => fn ($u) => $u->created_at?->toDateString(),
            'Last seen' => fn ($u) => $u->last_seen_at?->toDateTimeString(),
        ]);
    }

    public function statusOf(User $u): string
    {
        return $u->isSuspended() ? 'suspended' : ($u->hasVerifiedEmail() ? 'active' : 'unverified');
    }

    /** Search and role filter; the status tab applies on top. */
    private function base(bool $withRoles = true): Builder
    {
        $term = $this->term();
        $roles = $this->allowed($this->roleFilter, array_column(Role::cases(), 'value'));

        return User::query()
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q->where('users.name', 'like', "%{$term}%")->orWhere('users.email', 'like', "%{$term}%")))
            ->when($withRoles && $roles, fn ($q) => $q->role($roles));
    }

    private function withStatus(Builder $query, string $status): Builder
    {
        return $query
            ->when($status === 'suspended', fn ($q) => $q->whereNotNull('users.suspended_at'))
            ->when($status === 'active', fn ($q) => $q->whereNull('users.suspended_at')->whereNotNull('users.email_verified_at'))
            ->when($status === 'unverified', fn ($q) => $q->whereNull('users.suspended_at')->whereNull('users.email_verified_at'));
    }

    private function query(): Builder
    {
        return $this->withStatus($this->base(), $this->status)->with('roles');
    }

    public function render()
    {
        $actor = auth()->user();
        $viewed = $this->viewing ? User::with('roles', 'socialAccounts')->find($this->viewing) : null;

        $tabs = ['' => 'All', 'active' => 'Active', 'unverified' => 'Unverified', 'suspended' => 'Suspended'];
        $roleCounts = Role::cases();
        $byRole = $this->withStatus($this->base(false), $this->status)->join('model_has_roles', fn ($j) => $j->on('model_has_roles.model_id', '=', 'users.id')
            ->where('model_has_roles.model_type', (new User)->getMorphClass()))
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')->toBase()->selectRaw('roles.name as k, count(*) as n')->groupBy('roles.name')->pluck('n', 'k');

        return view('livewire.dashboard.users', [
            'rows' => $this->applySort($this->query(), 'created_at')->paginate($this->perPage),
            'tabs' => $tabs,
            'counts' => collect($tabs)->map(fn ($l, $k) => $this->withStatus($this->base(), $k)->count())->all(),
            'roleFacet' => array_map(fn (Role $r) => [$r->value, $r->label(), (int) ($byRole[$r->value] ?? 0)], $roleCounts),
            'trashed' => $actor->grant('users.restore') ? User::onlyTrashed()->count() : null,
            'viewed' => $viewed,
            'editingUser' => $this->editing ? User::find($this->editing) : null,
            'assignable' => UserAdmin::assignable($actor),
            'can' => [
                'update' => $actor->can('users.update'),
                'suspend' => $actor->can('users.suspend'),
                'delete' => $actor->can('users.delete'),
                'export' => $actor->can('users.export'),
            ],
        ]);
    }
}
