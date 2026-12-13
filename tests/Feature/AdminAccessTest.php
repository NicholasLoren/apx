<?php

use App\Enums\Role;

it('sends guests to the staff login', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});

it('lets verified staff and admins into the panel', function (Role $role) {
    $this->actingAs(userWithRole($role))->get('/admin')->assertOk();
})->with([Role::Staff, Role::Admin]);

it('keeps everyone else out of the panel', function (Role $role) {
    $this->actingAs(userWithRole($role))->get('/admin')->assertForbidden();
})->with([Role::Client, Role::Professional, Role::Company, Role::Lister]);

it('keeps unverified staff out of the panel', function () {
    $this->actingAs(userWithRole(Role::Staff, verified: false))->get('/admin')->assertForbidden();
});

it('limits Horizon to admins', function () {
    $this->actingAs(userWithRole(Role::Staff))->get('/horizon')->assertForbidden();
    $this->actingAs(userWithRole(Role::Admin))->get('/horizon')->assertOk();
});
