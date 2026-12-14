<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Support\Access\Catalogue;
use App\Support\Access\RoleGrants;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\Models\Role as RoleModel;
use Spatie\Permission\PermissionRegistrar;

/**
 * Idempotent: safe to run on every deploy. Creates every permission and role.
 * A role gets its default grants only when it is first created; after that,
 * edits made on the roles screen stand (`apx:roles:reset` restores defaults).
 * A permission added in a release is granted to the roles whose defaults have it.
 * Permissions no longer in the catalogue are removed.
 */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $names = Catalogue::names();
        $added = [];
        foreach ($names as $name) {
            if (PermissionModel::findOrCreate($name, 'web')->wasRecentlyCreated) {
                $added[] = $name;
            }
        }
        PermissionModel::whereNotIn('name', $names)->get()->each->delete();

        foreach (Role::cases() as $role) {
            $model = RoleModel::findOrCreate($role->value, 'web');
            if ($model->wasRecentlyCreated) {
                RoleGrants::sync($model, $role->defaults());

                continue;
            }

            // A permission new in this release goes to the roles whose defaults include it.
            $grants = RoleGrants::of($model);
            $new = collect($role->defaults())->filter(fn ($scope, $key) => in_array($scope->value === 'own' ? "{$key}.own" : $key, $added, true));
            if ($new->isNotEmpty()) {
                RoleGrants::sync($model, $grants + $new->all());
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
