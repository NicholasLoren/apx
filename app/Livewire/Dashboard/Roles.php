<?php

namespace App\Livewire\Dashboard;

use App\Enums\Ability;
use App\Enums\Permission;
use App\Enums\Resource;
use App\Enums\Role;
use App\Enums\Scope;
use App\Support\Access\RoleGrants;
use App\Support\Auditor;
use Livewire\Attributes\Url;
use Livewire\Component;
use Spatie\Permission\Models\Role as RoleModel;

/**
 * Roles and permissions (T-13, D-07, D-09). Everyone with `roles.browse` can
 * read the matrix; changing it needs `roles.update` (super admins by default).
 * The super admin role passes every check and cannot be edited.
 */
class Roles extends Component
{
    #[Url(as: 'role')]
    public string $selected = 'staff';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('roles.browse'), 403);
    }

    public function cycle(string $resource, string $ability): void
    {
        $role = $this->editableRole();
        $res = Resource::from($resource);
        $ab = Ability::from($ability);
        abort_unless($res->supports($ab), 422);

        $key = $res->key($ab);
        $grants = RoleGrants::of($role);
        $next = match ($grants[$key] ?? null) {
            null => $res->ownable() ? Scope::Own : Scope::All,
            Scope::Own => Scope::All,
            Scope::All => null,
        };

        if ($next) {
            $grants[$key] = $next;
        } else {
            unset($grants[$key]);
        }

        RoleGrants::sync($role, $grants);
        app(Auditor::class)->record('role.updated', $role, ['permission' => $key, 'scope' => $next?->value ?? 'none']);
    }

    public function toggle(string $permission): void
    {
        $role = $this->editableRole();
        $key = Permission::from($permission)->value;
        $grants = RoleGrants::of($role);
        $on = ! isset($grants[$key]);

        if ($on) {
            $grants[$key] = Scope::All;
        } else {
            unset($grants[$key]);
        }

        RoleGrants::sync($role, $grants);
        app(Auditor::class)->record('role.updated', $role, ['permission' => $key, 'scope' => $on ? 'all' : 'none']);
    }

    private function editableRole(): RoleModel
    {
        abort_unless(auth()->user()->can('roles.update'), 403);
        abort_if($this->selected === Role::SuperAdmin->value, 403);

        return RoleModel::findByName($this->selected, 'web');
    }

    public function render()
    {
        $roles = RoleModel::withCount('users')->with('permissions')->get()
            ->sortBy(fn (RoleModel $r) => array_search(Role::tryFrom($r->name), Role::cases(), true) ?? 99)->values();

        $current = $roles->firstWhere('name', $this->selected) ?? $roles->firstWhere('name', Role::Staff->value) ?? $roles->first();
        $this->selected = $current->name;

        return view('livewire.dashboard.roles', [
            'roles' => $roles,
            'current' => $current,
            'enum' => Role::tryFrom($current->name),
            'grants' => RoleGrants::of($current->load('permissions')),
            'locked' => $current->name === Role::SuperAdmin->value,
            'canEdit' => auth()->user()->can('roles.update') && $current->name !== Role::SuperAdmin->value,
        ]);
    }
}
