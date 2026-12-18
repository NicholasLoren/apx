<?php

use App\Enums\Role;
use App\Livewire\Account\RequestRole;
use App\Livewire\Dashboard\RoleRequests;
use App\Livewire\Dashboard\Trash;
use App\Livewire\Dashboard\Users;
use App\Models\Consultation;
use App\Models\RoleRequest;
use App\Models\User;
use App\Support\UserAdmin;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;

it('lists, searches and filters users for people with users.browse', function () {
    $admin = userWithRole(Role::Admin);
    $admin->update(['name' => 'Admin One', 'email' => 'admin-one@example.test']);
    userWithRole(Role::Client)->update(['name' => 'Grace Atim', 'email' => 'g.atim@example.test']);
    userWithRole(Role::Lister)->update(['name' => 'Okello Peter', 'email' => 'p.okello@example.test']); // fixed: a fake email could contain "grace"

    Livewire::actingAs($admin)->withQueryParams(['q' => 'grace'])->test(Users::class)->assertSee('Grace Atim')->assertDontSee('Okello Peter');
    Livewire::actingAs($admin)->withQueryParams(['role' => ['lister'], 'q' => ''])->test(Users::class)->assertSee('Okello Peter')->assertDontSee('Grace Atim');

    $this->actingAs(userWithRole(Role::Client))->get('/dashboard/users')->assertForbidden();
    $this->actingAs($admin)->get('/dashboard/users')->assertOk();
});

it('changes roles within the actor\'s reach and records it', function () {
    $admin = userWithRole(Role::Admin);
    $grace = userWithRole(Role::Client);

    Livewire::actingAs($admin)->test(Users::class)->call('editRoles', $grace->id)
        ->set('roles', ['client', 'lister', 'admin'])->call('saveRoles')->assertHasNoErrors();

    expect($grace->fresh()->getRoleNames()->sort()->values()->all())->toBe(['client', 'lister']); // admin needs a super admin
    $this->assertDatabaseHas('audit_logs', ['action' => 'user.roles_changed', 'actor_id' => $admin->id]);
});

it('protects super admins, admins and the actor\'s own account', function () {
    $admin = userWithRole(Role::Admin);
    $otherAdmin = userWithRole(Role::Admin);
    $super = userWithRole(Role::SuperAdmin);

    Livewire::actingAs($admin)->test(Users::class)->call('editRoles', $otherAdmin->id)->assertForbidden();
    Livewire::actingAs($admin)->test(Users::class)->call('suspend', $super->id, true)->assertForbidden();
    Livewire::actingAs($admin)->test(Users::class)->call('trash', $admin->id)->assertForbidden();

});

it('keeps the last super admin', function () {
    $a = userWithRole(Role::SuperAdmin);
    $b = userWithRole(Role::SuperAdmin);

    Livewire::actingAs($a)->test(Users::class)->call('editRoles', $b->id)->set('roles', ['client'])->call('saveRoles')->assertHasNoErrors();
    $b->refresh();
    expect($a->fresh()->isSuperAdmin())->toBeTrue();

    $b->syncRoles(['client']);
    expect(fn () => app(UserAdmin::class)->setRoles($a, $a, ['client']))->toThrow(AuthorizationException::class); // own account
    $c = userWithRole(Role::SuperAdmin);
    app(UserAdmin::class)->setRoles($c, $a, ['client']);
    expect(fn () => app(UserAdmin::class)->setRoles($a->fresh(), $c, ['client']))->toThrow(AuthorizationException::class); // a is no longer super
});

it('suspends: signs out, blocks sign-in, and reactivates', function () {
    $admin = userWithRole(Role::Admin);
    $grace = userWithRole(Role::Client);

    Livewire::actingAs($admin)->test(Users::class)->call('suspend', $grace->id, true)->assertDispatched('toast', fn ($e, $p) => str_contains($p['message'], 'is suspended'));
    expect($grace->fresh()->isSuspended())->toBeTrue();

    auth()->logout();
    $this->post('/login', ['email' => $grace->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->actingAs($grace->fresh())->get('/dashboard')->assertRedirect('/login');

    Livewire::actingAs($admin)->test(Users::class)->call('suspend', $grace->id, false);
    auth()->logout();
    $this->post('/login', ['email' => $grace->email, 'password' => 'password'])->assertRedirect('/dashboard');
});

it('moves users to the trash, restores them, and erases them for good (D-10, T-33)', function () {
    $admin = userWithRole(Role::Admin);
    $super = userWithRole(Role::SuperAdmin);
    $grace = userWithRole(Role::Client);
    Consultation::create(['user_id' => $grace->id, 'name' => 'Grace', 'email' => $grace->email, 'service' => 'geology', 'details' => 'x', 'source' => 'test']);

    Livewire::actingAs($admin)->test(Users::class)->call('trash', $grace->id);
    expect(User::find($grace->id))->toBeNull()->and(User::withTrashed()->find($grace->id))->not->toBeNull();

    Livewire::actingAs($admin)->test(Trash::class)->assertSee($grace->name)->call('restore', 'users', $grace->id);
    expect(User::find($grace->id))->not->toBeNull();

    Livewire::actingAs($admin)->test(Users::class)->call('trash', $grace->id);
    Livewire::actingAs($admin)->test(Trash::class)->call('forceDelete', 'users', $grace->id)->assertForbidden(); // admins cannot by default

    Livewire::actingAs($super)->test(Trash::class)->call('forceDelete', 'users', $grace->id);
    expect(User::withTrashed()->find($grace->id))->toBeNull()
        ->and(Consultation::sole()->email)->toStartWith('deleted-');
});

it('erases trashed records after 30 days', function () {
    $grace = userWithRole(Role::Client);
    $grace->delete();
    $c = Consultation::create(['name' => 'x', 'email' => 'x@y.z', 'service' => 'geology', 'details' => 'x', 'source' => 'test']);
    $c->delete();

    $this->artisan('apx:prune-personal-data')->assertSuccessful();
    expect(User::withTrashed()->count())->toBe(1);

    $this->travel(31)->days();
    $this->artisan('apx:prune-personal-data')->assertSuccessful();
    expect(User::withTrashed()->count())->toBe(0)->and(Consultation::withTrashed()->count())->toBe(0);
});

it('lets a client request a role and staff decide it (FR-111)', function () {
    $client = userWithRole(Role::Client);
    $staff = userWithRole(Role::Staff);

    Livewire::actingAs($client)->test(RequestRole::class)
        ->set('role', 'lister')->set('note', 'short')->call('submit')->assertHasErrors('note')
        ->set('note', 'We sell tin ore from Ntungamo, about 20 tonnes a month.')->call('submit')->assertHasNoErrors()->assertSee('Request sent');
    Livewire::actingAs($client)->test(RequestRole::class)->set('role', 'lister')->set('note', str_repeat('again ', 5))->call('submit')->assertHasErrors('role');

    $request = RoleRequest::sole();
    Livewire::actingAs($client)->test(RoleRequests::class)->assertForbidden();

    Livewire::actingAs($staff)->test(RoleRequests::class)->assertSee('We sell tin ore')
        ->call('startReject', $request->id)->call('reject')->assertHasErrors('reason')
        ->set('reason', 'Add your company registration first.')->call('reject')->assertHasNoErrors();
    expect($request->fresh()->status)->toBe('rejected');
    Livewire::actingAs($client)->test(RequestRole::class)->assertSee('Add your company registration first.');

    $again = RoleRequest::create(['user_id' => $client->id, 'role' => 'lister', 'note' => 'Registered now.']);
    Livewire::actingAs($staff)->test(RoleRequests::class)->call('approve', $again->id);
    expect($client->fresh()->hasRole('lister'))->toBeTrue();
});

it('does not let staff decide their own request', function () {
    $staff = userWithRole(Role::Staff);
    $own = RoleRequest::create(['user_id' => $staff->id, 'role' => 'lister', 'note' => 'Me']);

    Livewire::actingAs($staff)->test(RoleRequests::class)->call('approve', $own->id)->assertForbidden();
});
