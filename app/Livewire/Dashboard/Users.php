<?php

namespace App\Livewire\Dashboard;

use App\Enums\Role;
use App\Livewire\Concerns\EditsUserRoles;
use App\Livewire\Concerns\WithDataTable;
use App\Models\User;
use App\Support\Auditor;
use App\Support\UserAdmin;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Users (T-12): search, filter, quick view, change roles, suspend, move to trash, export. */
class Users extends Component
{
    use EditsUserRoles;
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

    /** "Change roles" for the selected people: add or remove one role. */
    public ?bool $bulkRoles = false;

    public string $bulkMode = 'add';

    public string $bulkRole = '';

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

        $moved = [];
        foreach (User::whereKey($this->selectedIds())->get() as $user) {
            if (UserAdmin::mayManage($actor, $user)) {
                $admin->trash($actor, $user);
                $moved[] = $user->id;
            }
        }
        $skipped = count($this->selectedIds()) - count($moved);
        $this->selected = [];
        $this->toast((count($moved) === 1 ? __('1 person') : count($moved).' people').__(' moved to the trash and signed out.')
            .($skipped ? __(' :skipped you may not manage stayed.', ['skipped' => $skipped]) : ''), $moved);
    }

    protected function restoreTrashed(array $ids): int
    {
        $actor = auth()->user();
        $n = 0;
        foreach (User::onlyTrashed()->whereKey($ids)->get() as $user) {
            if ($actor->can('users.delete') && UserAdmin::mayManage($actor, $user)) {
                $user->restore();
                app(Auditor::class)->record('user.restored', $user);
                $n++;
            }
        }

        return $n;
    }

    protected function matching(): Builder
    {
        return $this->query();
    }

    /** Add a role to, or remove it from, every selected person this admin may manage. */
    public function saveBulkRoles(UserAdmin $admin): void
    {
        $actor = auth()->user();
        abort_unless($actor->can('users.update'), 403);
        $allowed = array_map(fn (Role $r) => $r->value, UserAdmin::assignable($actor));
        $this->validate([
            'bulkMode' => ['required', 'in:add,remove'],
            'bulkRole' => ['required', 'in:'.implode(',', $allowed)],
        ], ['bulkRole.required' => __('Choose a role.'), 'bulkRole.in' => __('Choose a role you are allowed to give.')]);

        $done = 0;
        foreach (User::with('roles')->whereKey($this->selectedIds())->get() as $user) {
            if (! UserAdmin::mayManage($actor, $user)) {
                continue;
            }
            $roles = $user->getRoleNames()->all();
            $next = $this->bulkMode === 'add' ? array_values(array_unique([...$roles, $this->bulkRole])) : array_values(array_diff($roles, [$this->bulkRole]));
            if ($next !== $roles) {
                $admin->setRoles($actor, $user, $next);
                $done++;
            }
        }
        $label = Role::from($this->bulkRole)->label();
        [$this->bulkRoles, $this->bulkRole, $this->selected] = [false, '', []];
        $this->toast($done === 0 ? __('No roles changed.') : ($this->bulkMode === 'add' ? __(':value added to ', ['value' => $label]) : __(':value removed from ', ['value' => $label])).($done === 1 ? __('1 person.') : __(':done people.', ['done' => $done])));
    }

    public function suspend(int $id, bool $suspend, UserAdmin $admin): void
    {
        $user = User::findOrFail($id);
        $admin->suspend(auth()->user(), $user, $suspend);
        $this->toast($suspend ? __(':name is suspended and signed out everywhere.', ['name' => $user->name]) : __(':name can sign in again.', ['name' => $user->name]));
    }

    public function trash(int $id, UserAdmin $admin): void
    {
        $user = User::findOrFail($id);
        $admin->trash(auth()->user(), $user);
        $this->viewing = null;
        $this->selected = array_values(array_diff($this->selectedIds(), [$id]));
        $this->toast(__(':name moved to the trash and signed out.', ['name' => $user->name]), [$user->id]);
    }

    protected function exportPermission(): string
    {
        return 'users.export';
    }

    protected function exportName(): string
    {
        return 'users';
    }

    protected function exportQuery(): Builder
    {
        return $this->applySort($this->query(), 'created_at');
    }

    protected function exportColumns(): array
    {
        return [
            'name' => [__('Name'), fn ($u) => $u->name],
            'email' => [__('Email'), fn ($u) => $u->email],
            'roles' => [__('Roles'), fn ($u) => $u->getRoleNames()->implode(', ')],
            'status' => [__('Status'), fn ($u) => $this->statusOf($u)],
            'joined' => [__('Joined'), fn ($u) => $u->created_at?->toDateString()],
            'seen' => [__('Last seen (UTC)'), fn ($u) => $u->last_seen_at?->toDateTimeString()],
            'id' => ['ID', fn ($u) => $u->id],
        ];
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
            ->when($status === 'staff', fn ($q) => $q->where(fn ($w) => $w->permission('team.member')->orWhereHas('roles', fn ($r) => $r->where('name', Role::SuperAdmin->value))))
            ->when($status === 'suspended', fn ($q) => $q->whereNotNull('users.suspended_at'))
            ->when($status === 'active', fn ($q) => $q->whereNull('users.suspended_at')->whereNotNull('users.email_verified_at'))
            ->when($status === 'unverified', fn ($q) => $q->whereNull('users.suspended_at')->whereNull('users.email_verified_at'));
    }

    private function query(): Builder
    {
        return $this->withStatus($this->base(), $this->status)->with(['roles', 'media']);
    }

    public function render()
    {
        $actor = auth()->user();
        $viewed = $this->viewing ? User::with('roles', 'socialAccounts')->find($this->viewing) : null;

        $tabs = ['' => __('All'), 'staff' => __('Team'), 'active' => __('Active'), 'unverified' => __('Unverified'), 'suspended' => __('Suspended')];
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
