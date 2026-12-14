<?php

use App\Enums\Role;
use App\Livewire\Account\DeleteAccount;
use App\Livewire\Account\DownloadData;
use App\Models\AuditLog;
use App\Models\Consultation;
use App\Models\User;
use App\Support\Auditor;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

function consultationFor(?User $user, array $attributes = []): Consultation
{
    return Consultation::create($attributes + [
        'user_id' => $user?->id,
        'name' => $user?->name ?? 'Guest Person',
        'email' => $user?->email ?? 'guest@example.com',
        'service' => 'geology',
        'details' => 'Copper prospect near Kasese, need a sampling plan.',
    ]);
}

/** Decode the JSON file a Livewire action sent as a download. */
function downloadedJson($component): array
{
    return json_decode(base64_decode($component->effects['download']['content']), true);
}

describe('download my data', function () {
    it('shows the your data section on the account page', function () {
        $this->actingAs(userWithRole(Role::Client))->get(route('account'))
            ->assertOk()
            ->assertSee('Download my data')
            ->assertSee('Delete my account');
    });

    it('downloads the user\'s own data as JSON, without secrets', function () {
        $user = userWithRole(Role::Client);
        $other = User::factory()->create();
        consultationFor($user);
        consultationFor($other);
        app(Auditor::class)->record('role.granted', actor: $user);

        $component = Livewire::actingAs($user)->test(DownloadData::class)
            ->call('download')
            ->assertFileDownloaded('apxtract-data-'.now()->format('Y-m-d').'.json');

        $json = downloadedJson($component);
        $raw = base64_decode($component->effects['download']['content']);

        expect($json['profile']['email'])->toBe($user->email)
            ->and($json['profile'])->not->toHaveKeys(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])
            ->and($raw)->not->toContain($user->getAuthPassword())
            ->and($json['roles'])->toBe([Role::Client->value])
            ->and($json['consultations'])->toHaveCount(1)
            ->and($json['consultations'][0]['email'])->toBe($user->email)
            ->and(collect($json['audit_log'])->pluck('action')->all())->toBe(['role.granted']);
    });

    it('writes an audit row for the export', function () {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(DownloadData::class)->call('download');

        expect(AuditLog::where('action', 'user.data_exported')->sole())
            ->actor_id->toBe($user->id)
            ->subject_id->toBe($user->id);
    });

    it('rate limits exports', function () {
        $user = User::factory()->create();
        RateLimiter::clear('data-export:'.$user->id);
        $component = Livewire::actingAs($user)->test(DownloadData::class);

        foreach (range(1, DownloadData::MAX_PER_HOUR) as $i) {
            $component->call('download')->assertHasNoErrors();
        }

        $component->call('download')->assertHasErrors('download');
        expect(AuditLog::where('action', 'user.data_exported')->count())->toBe(DownloadData::MAX_PER_HOUR);
    });
});

describe('delete my account', function () {
    it('needs the current password and the confirmation', function () {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(DeleteAccount::class)
            ->set('password', 'wrong-password')
            ->call('delete')
            ->assertHasErrors(['password' => 'current_password', 'confirm' => 'accepted']);

        expect($user->fresh())->not->toBeNull();
        $this->assertAuthenticatedAs($user);
    });

    it('deletes the user, anonymises their consultations and signs them out', function () {
        $user = userWithRole(Role::Client);
        $mine = consultationFor($user);
        $guest = consultationFor(null);
        $email = $user->email;

        Livewire::actingAs($user)->test(DeleteAccount::class)
            ->set('password', 'password')
            ->set('confirm', true)
            ->call('delete')
            ->assertHasNoErrors()
            ->assertRedirect(route('home'));

        $this->assertGuest();
        expect(User::find($user->id))->toBeNull()
            ->and(DB::table('model_has_roles')->where('model_id', $user->id)->exists())->toBeFalse()
            ->and($mine->fresh())
            ->user_id->toBeNull()
            ->name->toBe('Deleted user')
            ->email->toBe("deleted-{$mine->id}@invalid")
            ->details->toBe("[removed at the user's request]")
            ->and($guest->fresh()->email)->toBe('guest@example.com');

        $log = AuditLog::where('action', 'user.deleted')->sole();
        expect($log->actor_id)->toBeNull()
            ->and($log->meta['user_id'])->toBe($user->id)
            ->and(json_encode($log->getAttributes()))->not->toContain($email)->not->toContain($user->name);
    });

    it('stays deleted when the user had a remember-me token', function () {
        $user = userWithRole(Role::Client);
        $user->forceFill(['remember_token' => 'abc123'])->save();

        Livewire::actingAs($user)->test(DeleteAccount::class)
            ->set('password', 'password')
            ->set('confirm', true)
            ->call('delete')
            ->assertHasNoErrors();

        expect(User::count())->toBe(0);
    });
});

describe('apx:prune-personal-data', function () {
    it('applies the retention schedule and is idempotent', function () {
        $old = $this->travelTo(now()->subMonths(25), fn () => consultationFor(null, ['email' => 'old@example.com']));
        $recent = consultationFor(null, ['email' => 'recent@example.com']);

        $oldLog = $this->travelTo(now()->subDays(91), fn () => AuditLog::create(['action' => 'x.old', 'ip' => '10.0.0.1', 'user_agent' => 'UA']));
        $newLog = AuditLog::create(['action' => 'x.new', 'ip' => '10.0.0.2', 'user_agent' => 'UA']);

        $stale = $this->travelTo(now()->subDays(31), fn () => User::factory()->unverified()->create());
        $staleConsultation = consultationFor($stale);
        $fresh = User::factory()->unverified()->create();
        $verifiedOld = $this->travelTo(now()->subDays(60), fn () => User::factory()->create());

        $this->artisan('apx:prune-personal-data')
            ->expectsOutputToContain('Consultations anonymised')
            ->assertSuccessful();

        expect($old->fresh())->email->toBe("deleted-{$old->id}@invalid")->name->toBe('Deleted user')
            ->and($recent->fresh()->email)->toBe('recent@example.com')
            ->and(DB::table('audit_logs')->find($oldLog->id))->ip->toBeNull()->user_agent->toBeNull()
            ->and(DB::table('audit_logs')->find($newLog->id))->ip->toBe('10.0.0.2')->user_agent->toBe('UA')
            ->and(User::find($stale->id))->toBeNull()
            ->and($staleConsultation->fresh()->user_id)->toBeNull()
            ->and($staleConsultation->fresh()->name)->toBe('Deleted user')
            ->and(User::find($fresh->id))->not->toBeNull()
            ->and(User::find($verifiedOld->id))->not->toBeNull()
            ->and(AuditLog::where('action', 'user.deleted')->sole()->meta)->toBe(['user_id' => $stale->id, 'reason' => 'unverified']);

        // A second run finds nothing left to do.
        $this->artisan('apx:prune-personal-data')->assertSuccessful();
        expect(AuditLog::where('action', 'user.deleted')->count())->toBe(1);
    });

    it('is scheduled daily', function () {
        $events = collect(app(Schedule::class)->events());

        expect($events->contains(fn ($e) => str_contains($e->command, 'apx:prune-personal-data')))->toBeTrue();
    });
});
