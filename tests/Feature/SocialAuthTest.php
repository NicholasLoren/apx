<?php

use App\Enums\Role;
use App\Livewire\Account\DeleteAccount;
use App\Models\SocialAccount;
use App\Models\User;
use App\Support\PersonalData;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as RemoteUser;
use Livewire\Livewire;

beforeEach(function () {
    seedRoles();
    config(['services.google.client_id' => 'id', 'services.google.client_secret' => 'secret', 'services.x.client_id' => 'id', 'services.x.client_secret' => 'secret']);
});

function remote(array $raw, string $id = 'g-123', ?string $email = 'grace@example.com', string $name = 'Grace Atim'): RemoteUser
{
    return (new RemoteUser)->setRaw($raw)->map(['id' => $id, 'email' => $email, 'name' => $name]);
}

function fakeProvider(string $provider, RemoteUser $user): void
{
    Socialite::shouldReceive('driver')->with($provider)->andReturn(Mockery::mock(['user' => $user]));
}

it('creates a verified Client account from a Google sign-in', function () {
    fakeProvider('google', remote(['email_verified' => true]));

    $this->get('/auth/google/callback?code=x')->assertRedirect('/dashboard');

    $user = User::firstWhere('email', 'grace@example.com');
    $this->assertAuthenticatedAs($user);
    expect($user->hasVerifiedEmail())->toBeTrue()
        ->and($user->hasPassword())->toBeFalse()
        ->and($user->hasRole(Role::Client->value))->toBeTrue()
        ->and($user->socialAccounts()->sole()->provider_user_id)->toBe('g-123');
});

it('signs a known provider identity back in', function () {
    $user = userWithRole(Role::Client);
    SocialAccount::create(['user_id' => $user->id, 'provider' => 'x', 'provider_user_id' => 'x-9']);
    fakeProvider('x', remote([], 'x-9', null));

    $this->get('/auth/x/callback?code=x')->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
});

it('links a provider-verified email to the existing account', function () {
    $user = userWithRole(Role::Client);
    fakeProvider('google', remote(['email_verified' => true], email: $user->email));

    $this->get('/auth/google/callback?code=x');

    $this->assertAuthenticatedAs($user);
    expect(User::count())->toBe(1)->and($user->socialAccounts()->count())->toBe(1);
});

it('refuses to link an existing account by an unverified email', function () {
    $user = userWithRole(Role::Client);
    fakeProvider('google', remote(['email_verified' => false], email: $user->email));

    $this->get('/auth/google/callback?code=x')->assertRedirect('/login')->assertSessionHasErrors('social');

    $this->assertGuest();
    expect($user->socialAccounts()->count())->toBe(0);
});

it('will not sign the owner of an email into an account someone else opened with it and never confirmed', function () {
    $squatter = userWithRole(Role::Client, verified: false); // registered with the victim's address
    fakeProvider('google', remote(['email_verified' => true], email: $squatter->email));

    $this->get('/auth/google/callback?code=x')->assertRedirect('/login')->assertSessionHasErrors('social');

    $this->assertGuest();
    expect($squatter->socialAccounts()->count())->toBe(0);
});

it('asks for another option when X shares no email', function () {
    fakeProvider('x', remote([], 'x-1', null));

    $this->get('/auth/x/callback?code=x')->assertSessionHasErrors('social');

    $this->assertGuest();
    expect(User::count())->toBe(0);
});

it('keeps staff on email and password', function () {
    $staff = userWithRole(Role::Staff);
    fakeProvider('google', remote(['email_verified' => true], email: $staff->email));

    $this->get('/auth/google/callback?code=x')->assertSessionHasErrors(['social' => 'Staff accounts sign in with email and password.']);

    $this->assertGuest();
});

it('explains a cancelled sign-in', function () {
    $this->get('/auth/google/callback?error=access_denied')
        ->assertRedirect('/login')
        ->assertSessionHasErrors(['social' => 'You cancelled signing in with Google. Choose another way to continue.']);
});

it('explains a provider that is not set up', function () {
    config(['services.x.client_id' => null]);

    $this->get('/auth/x/redirect')->assertRedirect('/login')->assertSessionHasErrors('social');
});

it('rejects unknown providers', function () {
    $this->get('/auth/myspace/redirect')->assertNotFound();
});

it('connects a provider to the signed-in account, once', function () {
    $user = userWithRole(Role::Client);
    $other = userWithRole(Role::Client);
    SocialAccount::create(['user_id' => $other->id, 'provider' => 'x', 'provider_user_id' => 'taken']);

    fakeProvider('google', remote(['email_verified' => true], 'g-mine', 'me@gmail.com'));
    $this->actingAs($user)->get('/auth/google/callback?code=x')->assertRedirect('/account')->assertSessionHas('status');
    expect($user->socialAccounts()->sole()->email)->toBe('me@gmail.com');

    fakeProvider('x', remote([], 'taken'));
    $this->actingAs($user)->get('/auth/x/callback?code=x')->assertSessionHasErrors('social');
});

it('will not disconnect the only way to sign in', function () {
    $user = userWithRole(Role::Client);
    $user->forceFill(['password' => null])->save();
    SocialAccount::create(['user_id' => $user->id, 'provider' => 'google', 'provider_user_id' => 'g']);

    $this->actingAs($user)->delete('/auth/google')->assertSessionHasErrors('social');
    expect($user->socialAccounts()->count())->toBe(1);

    $user->forceFill(['password' => 'a-new-password'])->save();
    $this->actingAs($user)->delete('/auth/google')->assertSessionHas('status');
    expect($user->socialAccounts()->count())->toBe(0);
});

it('lets a provider-only user set a password without a current one', function () {
    $user = userWithRole(Role::Client);
    $user->forceFill(['password' => null])->save();

    $this->actingAs($user)->put('/user/password', ['password' => 'Kasese-copper-2026'])->assertSessionHasNoErrors();

    expect($user->fresh()->hasPassword())->toBeTrue();
});

it('lets a provider-only user delete their account by typing their email', function () {
    $user = userWithRole(Role::Client);
    $user->forceFill(['password' => null])->save();
    SocialAccount::create(['user_id' => $user->id, 'provider' => 'google', 'provider_user_id' => 'g']);

    Livewire::actingAs($user)->test(DeleteAccount::class)
        ->set('password', 'wrong@example.com')->set('confirm', true)->call('delete')->assertHasErrors('password')
        ->set('password', strtoupper($user->email))->call('delete')->assertHasNoErrors();

    expect(User::count())->toBe(0)->and(SocialAccount::count())->toBe(0);
});

it('includes connected sign-in methods in the data export', function () {
    $user = userWithRole(Role::Client);
    SocialAccount::create(['user_id' => $user->id, 'provider' => 'x', 'provider_user_id' => 'x-1', 'email' => 'me@x.test']);

    expect(app(PersonalData::class)->export($user)['connected_sign_in'][0])->toMatchArray(['provider' => 'x', 'email' => 'me@x.test'])
        ->not->toHaveKey('provider_user_id');
});

it('shows provider buttons only when they are configured', function () {
    $this->get('/login')->assertSee('Continue with Google')->assertSee('Continue with X');

    config(['services.x.client_id' => null]);
    $this->get('/login')->assertSee('Continue with Google')->assertDontSee('Continue with X');
});
