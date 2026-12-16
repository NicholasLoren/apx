<?php

use App\Enums\Role;
use App\Models\Consultation;
use App\Models\Inquiry;
use App\Models\Listing;
use App\Models\RoleRequest;
use App\Models\User;
use App\Notifications\ConsultationBooked;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Database\Seeders\MineralsSeeder;
use Database\Seeders\TaxonomySeeder;
use Database\Seeders\UgandaLocationsSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

function seedDemoBasics(): void
{
    seedRoles();
    app(TaxonomySeeder::class)->run();
    app(MineralsSeeder::class)->run();
    app(UgandaLocationsSeeder::class)->run();
}

it('seeds demo accounts and content on a server, with a random password printed once', function () {
    seedDemoBasics();
    app()->detectEnvironment(fn () => 'production');

    Artisan::call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);
    $output = Artisan::output();
    preg_match('/Their password, shown only now: (\S+)/', $output, $m);

    $super = User::firstWhere('email', 'super@apxtract.test');
    expect($m[1] ?? null)->not->toBeNull()
        ->and(Hash::check($m[1], $super->password))->toBeTrue()
        ->and(Hash::check('password', $super->password))->toBeFalse()
        ->and($super->hasRole(Role::SuperAdmin->value))->toBeTrue()->and($super->email_verified_at)->not->toBeNull()
        ->and(User::where('email', 'like', '%@apxtract.test')->count())->toBe(count(DemoSeeder::ACCOUNTS))
        ->and(Listing::count())->toBe(6)->and(Listing::where('status', 'approved')->count())->toBe(3)
        ->and(Consultation::where('source', 'demo')->count())->toBe(7)
        ->and(Consultation::where('status', 'booked')->whereNotNull('booked_for')->count())->toBe(2)
        ->and(Inquiry::whereNotNull('verified_at')->count())->toBe(3)
        ->and(RoleRequest::count())->toBe(1);

    // Running it again adds nothing and keeps the password.
    Artisan::call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);
    expect(Artisan::output())->not->toContain('shown only now')
        ->and(User::count())->toBe(count(DemoSeeder::ACCOUNTS))->and(Listing::count())->toBe(6)
        ->and(Consultation::count())->toBe(7)->and(Inquiry::count())->toBe(3)->and(RoleRequest::count())->toBe(1)
        ->and(Hash::check($m[1], $super->fresh()->password))->toBeTrue();
});

it('uses DEMO_PASSWORD when it is set, and never prints it', function () {
    seedDemoBasics();
    app()->detectEnvironment(fn () => 'production');
    config(['app.demo_password' => 'a-long-demo-passphrase']);

    Artisan::call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);
    expect(Artisan::output())->toContain('DEMO_PASSWORD')->not->toContain('a-long-demo-passphrase')
        ->and(Hash::check('a-long-demo-passphrase', User::firstWhere('email', 'admin@apxtract.test')->password))->toBeTrue();
});

it('seeds no demo data in production unless APP_DEMO is on', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['app.demo' => false]);
    app(DatabaseSeeder::class)->run();
    expect(User::count())->toBe(0)->and(Listing::count())->toBe(0);

    config(['app.demo' => true]);
    app(DatabaseSeeder::class)->run();
    expect(User::count())->toBe(count(DemoSeeder::ACCOUNTS))->and(Listing::count())->toBe(6);
});

it('never emails a .test address', function () {
    config(['mail.default' => 'array']);
    $c = Consultation::create(['name' => 'Okello', 'email' => 'okello@example.test', 'service' => 'geology', 'details' => 'Licence renewal help', 'source' => 'test']);
    $c->forceFill(['status' => 'booked', 'booked_for' => now()->addDay()])->save();

    Notification::route('mail', ['okello@example.test' => 'Okello'])->notify(new ConsultationBooked($c));
    User::factory()->create(['email' => 'demo@apxtract.test'])->notify(new ConsultationBooked($c));
    expect(app('mailer')->getSymfonyTransport()->messages())->toHaveCount(0);

    Notification::route('mail', 'okello@example.com')->notify(new ConsultationBooked($c));
    expect(app('mailer')->getSymfonyTransport()->messages())->toHaveCount(1);
});
