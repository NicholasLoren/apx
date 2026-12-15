<?php

use App\Enums\Role;
use App\Livewire\Dashboard\Invitations;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\InvitationSent;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(fn () => Notification::fake());

function invite(User $by, string $email = 'winnie@example.com', Role $role = Role::Staff)
{
    $component = Livewire::actingAs($by)->test(Invitations::class)
        ->set('email', $email)->set('name', 'Winnie')->set('role', $role->value)->call('send');
    auth()->logout(); // the invitee is someone else

    return $component;
}

function sentToken(string $email): string
{
    $token = null;
    Notification::assertSentTo(new AnonymousNotifiable, InvitationSent::class, function ($n, $channels, $notifiable) use ($email, &$token) {
        if ($notifiable->routes['mail'] === $email) {
            $token = $n->token;
        }

        return true;
    });

    return $token;
}

it('sends an invitation with a hashed, expiring token', function () {
    invite(userWithRole(Role::Admin))->assertHasNoErrors()->assertDispatched('toast', fn ($e, $p) => str_contains($p['message'], 'Invitation sent to winnie@example.com'));

    $invitation = Invitation::sole();
    $token = sentToken('winnie@example.com');
    expect($invitation->token_hash)->toBe(hash('sha256', $token))->not->toBe($token)
        ->and($invitation->expires_at->isSameDay(now()->addDays(7)))->toBeTrue()
        ->and($invitation->isPending())->toBeTrue();
    $this->assertDatabaseHas('audit_logs', ['action' => 'invitation.sent']);
});

it('lets only super admins invite admins (D-08)', function () {
    invite(userWithRole(Role::Admin), role: Role::Admin)->assertHasErrors('role');
    invite(userWithRole(Role::SuperAdmin), role: Role::Admin)->assertHasNoErrors();
});

it('refuses people without the invite permission', function () {
    Livewire::actingAs(userWithRole(Role::Staff))->test(Invitations::class)->assertForbidden();
});

it('refuses a second pending invitation for the same email', function () {
    $admin = userWithRole(Role::Admin);
    invite($admin);
    invite($admin)->assertHasErrors('email');
});

it('creates a verified account with the invited role', function () {
    invite(userWithRole(Role::Admin));
    $token = sentToken('winnie@example.com');

    $this->get("/invitations/{$token}")->assertOk()->assertSee('Join APXTRACT')->assertSee('winnie@example.com');
    $this->post("/invitations/{$token}", ['name' => 'Winnie Kiggundu', 'password' => 'Kasese-copper-2026'])->assertRedirect('/dashboard');

    $user = User::firstWhere('email', 'winnie@example.com');
    $this->assertAuthenticatedAs($user);
    expect($user->hasVerifiedEmail())->toBeTrue()
        ->and($user->hasRole('staff'))->toBeTrue()
        ->and(Invitation::sole()->accepted_by)->toBe($user->id);

    auth()->logout();
    $this->get("/invitations/{$token}")->assertSee('This invitation was already used');
    $this->post("/invitations/{$token}", ['name' => 'Again', 'password' => 'Kasese-copper-2026'])->assertStatus(410);
});

it('adds the role to an existing account only when signed in as it', function () {
    $existing = userWithRole(Role::Client);
    invite(userWithRole(Role::Admin), $existing->email, Role::Analyst);
    $token = sentToken($existing->email);

    $this->get("/invitations/{$token}")->assertSee('Log in to accept');
    $this->post("/invitations/{$token}")->assertForbidden();
    $this->actingAs(userWithRole(Role::Client))->post("/invitations/{$token}")->assertForbidden();

    $this->actingAs($existing)->post("/invitations/{$token}")->assertRedirect('/dashboard');
    expect($existing->fresh()->hasRole('analyst'))->toBeTrue();
});

it('stops expired, revoked and resent links', function () {
    $admin = userWithRole(Role::Admin);
    invite($admin);
    $first = sentToken('winnie@example.com');
    $invitation = Invitation::sole();

    Livewire::actingAs($admin)->test(Invitations::class)->call('resend', $invitation->id)->assertDispatched('toast', fn ($e, $p) => str_contains($p['message'], 'Invitation sent again'));
    $this->get("/invitations/{$first}")->assertSee('This link does not work');

    Livewire::actingAs($admin)->test(Invitations::class)->call('revoke', $invitation->id);
    expect($invitation->fresh()->status())->toBe('revoked');

    $this->travel(8)->days();
    invite($admin, 'late@example.com');
    $late = sentToken('late@example.com');
    $this->travel(8)->days();
    $this->get("/invitations/{$late}")->assertSee('This invitation has expired');
    $this->post("/invitations/{$late}", ['name' => 'Late', 'password' => 'Kasese-copper-2026'])->assertStatus(410);
});

it('sends a team member without a password to set one', function () {
    $joined = userWithRole(Role::Client);
    $joined->forceFill(['password' => null])->save();
    invite(userWithRole(Role::Admin), $joined->email);

    $this->actingAs($joined)->post('/invitations/'.sentToken($joined->email))->assertRedirect('/account');
});

it('filters invitations by status and search in the URL', function () {
    $admin = userWithRole(Role::Admin);
    invite($admin, 'a@example.com');
    invite($admin, 'b@example.com');
    Invitation::firstWhere('email', 'b@example.com')->forceFill(['revoked_at' => now()])->save();

    // All is the default view; Pending hides closed ones.
    Livewire::actingAs($admin)->test(Invitations::class)->assertSet('status', 'all')
        ->assertSee('a@example.com')->assertSee('b@example.com');
    Livewire::actingAs($admin)->withQueryParams(['status' => 'pending'])->test(Invitations::class)
        ->assertSee('a@example.com')->assertDontSee('b@example.com');
    Livewire::actingAs($admin)->withQueryParams(['q' => 'b@'])->test(Invitations::class)
        ->assertSee('b@example.com')->assertDontSee('a@example.com');
});

it('deletes invitations 90 days after they close', function () {
    invite(userWithRole(Role::Admin));

    $this->travel(7 + 89)->days();
    $this->artisan('apx:prune-personal-data');
    expect(Invitation::count())->toBe(1);

    $this->travel(2)->days();
    $this->artisan('apx:prune-personal-data');
    expect(Invitation::count())->toBe(0);
});
