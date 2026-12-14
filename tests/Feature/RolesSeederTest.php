<?php

use App\Enums\Permission;
use App\Enums\Role;
use App\Enums\Scope;
use App\Support\Access\Catalogue;
use App\Support\Access\RoleGrants;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\Models\Role as RoleModel;

it('creates every built-in role and permission, and can run twice', function () {
    seedRoles();
    seedRoles();

    expect(RoleModel::pluck('name')->sort()->values()->all())
        ->toBe(collect(Role::cases())->map->value->sort()->values()->all())
        ->and(PermissionModel::count())->toBe(count(Catalogue::names()));
});

it('names permissions resource.ability, with .own for own-records grants (D-09)', function () {
    expect(Catalogue::names())
        ->toContain('listings.update', 'listings.update.own', 'users.inviteAdmin', 'team.member')
        ->not->toContain('kyc.create', 'kyc.view.own', 'invitations.create');
});

it('gives each role its defaults', function () {
    seedRoles();
    $grants = fn (Role $r) => RoleGrants::of(RoleModel::findByName($r->value));

    expect($grants(Role::SuperAdmin))->toBeEmpty() // passes every check instead
        ->and($grants(Role::Admin))->toHaveKey(Permission::UsersInvite->value)->not->toHaveKey(Permission::UsersInviteAdmin->value)
        ->and($grants(Role::Admin)['roles.browse'])->toBe(Scope::All)->and($grants(Role::Admin))->not->toHaveKey('roles.update')
        ->and($grants(Role::Staff))->toHaveKey(Permission::TeamMember->value)
        ->and($grants(Role::Client)['consultations.browse'])->toBe(Scope::Own)
        ->and($grants(Role::Client))->not->toHaveKey(Permission::TeamMember->value)
        ->and($grants(Role::Lister)['listings.update'])->toBe(Scope::Own);
});

it('keeps edits made on the roles screen when it runs again', function () {
    seedRoles();
    $staff = RoleModel::findByName(Role::Staff->value);
    RoleGrants::sync($staff, ['audit.browse' => Scope::All]);

    seedRoles();

    expect(RoleGrants::of($staff->fresh()))->toBe(['audit.browse' => Scope::All]);
});

it('removes permissions that left the catalogue', function () {
    seedRoles();
    PermissionModel::create(['name' => 'access admin panel', 'guard_name' => 'web']);

    seedRoles();

    expect(PermissionModel::where('name', 'access admin panel')->exists())->toBeFalse();
});

it('restores defaults with apx:roles:reset', function () {
    seedRoles();
    RoleGrants::sync(RoleModel::findByName(Role::Staff->value), []);

    $this->artisan('apx:roles:reset', ['role' => ['staff'], '--force' => true])->assertSuccessful();

    expect(RoleGrants::of(RoleModel::findByName(Role::Staff->value)))->toEqual(Role::Staff->defaults());
});
