<?php

use App\Enums\Role;
use App\Livewire\Styleguide\FormDemo;
use Livewire\Livewire;

it('is open outside production', function () {
    $this->get('/styleguide')->assertOk()->assertSee('Styleguide')->assertSeeLivewire(FormDemo::class);
});

it('is hidden from guests and clients in production', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->get('/styleguide')->assertNotFound();
    $this->actingAs(userWithRole(Role::Client))->get('/styleguide')->assertNotFound();
});

it('is open to staff in production', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->actingAs(userWithRole(Role::Staff))->get('/styleguide')->assertOk();
});

it('validates the demo form on the server', function () {
    Livewire::test(FormDemo::class)
        ->set('email', 'not-an-email')
        ->set('mineral', 'unobtainium')
        ->call('submit')
        ->assertHasErrors(['email' => 'email', 'mineral' => 'in', 'message' => 'required'])
        ->assertSet('sent', false);

    Livewire::test(FormDemo::class)
        ->set('email', 'buyer@example.com')
        ->set('mineral', 'copper')
        ->set('message', 'Looking for copper concentrate offtake.')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('sent', true)
        ->assertSet('email', '');
});
