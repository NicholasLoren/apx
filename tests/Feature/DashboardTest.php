<?php

use App\Enums\Role;
use App\Enums\Scope;
use App\Livewire\Dashboard\Roles;
use App\Models\Consultation;
use App\Support\Access\RoleGrants;
use App\Support\Dashboard\Overview;
use Livewire\Livewire;
use Spatie\Permission\Models\Role as RoleModel;

it('sends people to the dashboard after signing in', function () {
    expect(config('fortify.home'))->toBe('/dashboard');
    $this->get('/dashboard')->assertRedirect('/login');
});

it('shows a client their own requests and no team screens', function () {
    $client = userWithRole(Role::Client);
    Consultation::create(['user_id' => $client->id, 'name' => 'a', 'email' => 'a@b.c', 'service' => 'geology', 'details' => 'Sampling at Kilembe', 'source' => 'test']);

    $this->actingAs($client)->get('/dashboard')->assertOk()
        ->assertSee('Your consultation requests')->assertSee('Sampling at Kilembe')
        ->assertSee('My consultations')
        ->assertDontSee('Roles and permissions')->assertDontSee('Invitations')->assertDontSee('Audit log')->assertSee('Recent activity on your account');

    $this->actingAs($client)->get('/dashboard/roles')->assertForbidden();
    $this->actingAs($client)->get('/dashboard/invitations')->assertForbidden();
});

it('builds the menu from permissions', function () {
    $this->actingAs(userWithRole(Role::Staff))->get('/dashboard')->assertOk()
        ->assertSee('Listing moderation')->assertSee('Service orders')->assertDontSee('KYC checks')->assertDontSee('Roles and permissions');
    $this->actingAs(userWithRole(Role::KycOfficer))->get('/dashboard')->assertOk()->assertSee('KYC checks');

    $this->actingAs(userWithRole(Role::Admin))->get('/dashboard')->assertOk()
        ->assertSee('Roles and permissions')->assertSee('Invitations')->assertSee('Recent activity');
});

it('shows the roles matrix read-only to admins', function () {
    $admin = userWithRole(Role::Admin);

    $this->actingAs($admin)->get('/dashboard/roles?role=staff')->assertOk()
        ->assertSee('Read only. Only a super admin can change roles.');

    Livewire::actingAs($admin)->test(Roles::class)->call('cycle', 'audit', 'browse')->assertForbidden();
});

it('lets a super admin change a role and records it', function () {
    $super = userWithRole(Role::SuperAdmin);
    $staff = fn () => RoleGrants::of(RoleModel::findByName('staff'));

    Livewire::actingAs($super)->test(Roles::class)->set('selected', 'staff')->call('cycle', 'audit', 'browse');
    expect($staff()['audit.browse'])->toBe(Scope::All); // audit has no own scope

    Livewire::actingAs($super)->test(Roles::class)->set('selected', 'staff')->call('cycle', 'listings', 'update');
    expect($staff())->not->toHaveKey('listings.update'); // all → none

    Livewire::actingAs($super)->test(Roles::class)->set('selected', 'staff')->call('cycle', 'listings', 'update');
    expect($staff()['listings.update'])->toBe(Scope::Own); // none → own

    Livewire::actingAs($super)->test(Roles::class)->set('selected', 'staff')->call('toggle', 'team.member');
    expect($staff())->not->toHaveKey('team.member');

    $this->assertDatabaseHas('audit_logs', ['action' => 'role.updated', 'actor_id' => $super->id]);
});

it('never edits the super admin role or abilities a resource lacks', function () {
    $super = userWithRole(Role::SuperAdmin);

    Livewire::actingAs($super)->test(Roles::class)->set('selected', 'super-admin')->call('cycle', 'audit', 'browse')->assertForbidden();
    Livewire::actingAs($super)->test(Roles::class)->set('selected', 'staff')->call('cycle', 'kyc', 'create')->assertStatus(422);
});

it('shows every queue a team member may act on, each linking to its queue (FR-121)', function () {
    $admin = userWithRole(Role::Admin);
    $keys = collect(Overview::tiles($admin))->pluck('url', 'key');
    expect($keys->keys()->all())->toContain('consultations', 'moderation', 'kyc', 'profile-review', 'service-orders', 'reconciliation', 'prices', 'role-requests')
        ->and($keys['kyc'])->toBe(route('dashboard.kyc'));
    $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('Identity checks')->assertSee('Payments to check');

    $finance = userWithRole(Role::FinanceOfficer);
    expect(collect(Overview::tiles($finance))->pluck('key')->all())->toContain('reconciliation')->not->toContain('moderation');
});
