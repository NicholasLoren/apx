<?php

namespace App\Support\Access;

use App\Enums\Role;
use App\Enums\Scope;
use Spatie\Permission\Models\Role as RoleModel;
use Spatie\Permission\PermissionRegistrar;

/** Reads and writes a role's grants as `key => Scope` (D-09). */
class RoleGrants
{
    /** @return array<string, Scope> */
    public static function of(RoleModel $role): array
    {
        $grants = [];

        foreach ($role->permissions->pluck('name') as $name) {
            if (str_ends_with($name, '.own')) {
                $grants[substr($name, 0, -4)] ??= Scope::Own;
            } else {
                $grants[$name] = Scope::All;
            }
        }

        return $grants;
    }

    /** @param array<string, Scope> $grants */
    public static function sync(RoleModel $role, array $grants): void
    {
        $names = collect($grants)
            ->map(fn (Scope $scope, string $key) => $scope === Scope::Own ? "{$key}.own" : $key)
            ->values()->all();

        $role->syncPermissions($names);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public static function reset(Role $role): void
    {
        static::sync(RoleModel::findOrCreate($role->value, 'web'), $role->defaults());
    }
}
