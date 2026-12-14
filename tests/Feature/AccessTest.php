<?php

use App\Enums\Role;
use App\Enums\Scope;
use App\Models\Consultation;
use App\Models\User;

it('resolves grants to all, own or none (D-09)', function () {
    $client = userWithRole(Role::Client);
    $staff = userWithRole(Role::Staff);

    expect($client->grant('consultations.browse'))->toBe(Scope::Own)
        ->and($staff->grant('consultations.browse'))->toBe(Scope::All)
        ->and($client->grant('users.browse'))->toBeNull();
});

it('limits own grants to the user\'s records', function () {
    $client = userWithRole(Role::Client);
    $mine = Consultation::create(['user_id' => $client->id, 'name' => 'a', 'email' => 'a@b.c', 'service' => 'geology', 'details' => 'x', 'source' => 'test']);
    $theirs = Consultation::create(['user_id' => User::factory()->create()->id, 'name' => 'b', 'email' => 'b@b.c', 'service' => 'geology', 'details' => 'x', 'source' => 'test']);

    expect($client->mayOn('consultations.view', $mine))->toBeTrue()
        ->and($client->mayOn('consultations.view', $theirs))->toBeFalse()
        ->and(userWithRole(Role::Staff)->mayOn('consultations.view', $theirs))->toBeTrue();
});

it('lets a super admin pass every check (D-07)', function () {
    $super = userWithRole(Role::SuperAdmin);

    expect($super->can('roles.update'))->toBeTrue()
        ->and($super->can('users.inviteAdmin'))->toBeTrue()
        ->and($super->grant('listings.forceDelete'))->toBe(Scope::All);
});

it('makes a super admin from the command line', function () {
    seedRoles();
    $user = User::factory()->create();

    $this->artisan('apx:make-admin', ['email' => $user->email, '--super' => true])->assertSuccessful();

    expect($user->fresh()->isSuperAdmin())->toBeTrue();
});

it('keeps team members on password sign-in and out of Horizon unless granted', function () {
    expect(userWithRole(Role::Analyst)->isTeamMember())->toBeTrue()
        ->and(userWithRole(Role::Lister)->isTeamMember())->toBeFalse();

    $this->actingAs(userWithRole(Role::Analyst))->get('/horizon')->assertForbidden();
});
