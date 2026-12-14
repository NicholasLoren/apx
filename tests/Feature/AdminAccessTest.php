<?php

use App\Enums\Role;

// D-03 / T-10: Filament is gone. Everyone will use one dashboard (D-11, T-11).
it('no longer serves the Filament panel', function () {
    $this->get('/admin')->assertNotFound();
    $this->get('/admin/login')->assertNotFound();
    $this->actingAs(userWithRole(Role::Admin))->get('/admin')->assertNotFound();
});

it('limits Horizon to admins', function () {
    $this->actingAs(userWithRole(Role::Staff))->get('/horizon')->assertForbidden();
    $this->actingAs(userWithRole(Role::Admin))->get('/horizon')->assertOk();
});
