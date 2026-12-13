<?php

use App\Enums\Permission;
use App\Enums\Role;
use Spatie\Permission\Models\Role as RoleModel;

it('creates every FRD role and can run twice', function () {
    seedRoles();
    seedRoles();

    expect(RoleModel::pluck('name')->sort()->values()->all())
        ->toBe(collect(Role::cases())->map->value->sort()->values()->all());
});

it('gives admins every permission and staff a subset', function () {
    seedRoles();

    expect(RoleModel::findByName('admin')->permissions)->toHaveCount(count(Permission::cases()))
        ->and(RoleModel::findByName('staff')->hasPermissionTo(Permission::ManageRoles->value))->toBeFalse()
        ->and(RoleModel::findByName('client')->permissions)->toBeEmpty();
});
