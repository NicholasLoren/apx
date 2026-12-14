<?php

use App\Enums\Role;
use App\Models\User;

it('renders every auth screen', function (string $uri) {
    $this->get($uri)->assertOk()->assertSee('<h1', false);
})->with(['/login', '/register', '/forgot-password', '/reset-password/some-token']);

it('registers a user as a Client and asks them to verify', function () {
    seedRoles();

    $this->post('/register', [
        'name' => 'Amina Nakato',
        'email' => 'amina@example.com',
        'password' => 'correct-horse-battery',
        'password_confirmation' => 'correct-horse-battery',
    ])->assertRedirect('/dashboard');

    $user = User::where('email', 'amina@example.com')->firstOrFail();
    expect($user->hasRole(Role::Client->value))->toBeTrue()
        ->and($user->hasVerifiedEmail())->toBeFalse();

    $this->get('/account')->assertRedirect('/email/verify');
    $this->get('/email/verify')->assertOk()->assertSee('amina@example.com');
});

it('logs in with valid credentials and rejects invalid ones', function () {
    $user = userWithRole(Role::Client);

    $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($user);
});

it('invalidates the session on logout (FR-110)', function () {
    $user = userWithRole(Role::Client);

    $this->actingAs($user)->post('/logout')->assertRedirect('/');
    $this->assertGuest();
});

it('shows the account page to verified users', function () {
    $user = userWithRole(Role::Client);

    $this->actingAs($user)->get('/account')
        ->assertOk()
        ->assertSee($user->email)
        ->assertSee('Client');
});
