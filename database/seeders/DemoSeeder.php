<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Demo data: an account for every role, and listings, consultations,
 * enquiries and a role request for them to work on. Runs locally, and on a
 * server with APP_DEMO=true (DatabaseSeeder). Safe to run again: each part
 * skips what is already there, and existing accounts keep their password.
 *
 * Every demo address ends in .test, which the app never emails
 * (AppServiceProvider). Locally every password is "password"; elsewhere it is
 * DEMO_PASSWORD, or a random one printed once.
 */
class DemoSeeder extends Seeder
{
    /** email => [name, role] */
    public const ACCOUNTS = [
        'super@apxtract.test' => ['Demo Super Admin', Role::SuperAdmin],
        'admin@apxtract.test' => ['Demo Admin', Role::Admin],
        'staff@apxtract.test' => ['Demo Staff', Role::Staff],
        'analyst@apxtract.test' => ['Demo Analyst', Role::Analyst],
        'lister@apxtract.test' => ['Demo Lister', Role::Lister],
        'client@apxtract.test' => ['Demo Client', Role::Client],
    ];

    public function run(): void
    {
        $this->accounts();
        $this->call([DemoListingsSeeder::class, DemoWorkSeeder::class]);
    }

    private function accounts(): void
    {
        $local = app()->environment('local');
        $password = $local ? 'password' : (config('app.demo_password') ?: Str::password(20, symbols: false));
        $created = [];

        foreach (self::ACCOUNTS as $email => [$name, $role]) {
            $user = User::firstWhere('email', $email);
            if (! $user) {
                $user = User::create(['email' => $email, 'name' => $name, 'password' => $password]);
                $created[] = $email;
            }
            $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now()])->save(); // not mass assignable
            $user->syncRoles(array_unique([Role::Client->value, $role->value]));
        }

        if (! $created || $local || ! $this->command) {
            return;
        }
        $this->command->newLine();
        $this->command->warn('  Demo accounts created: '.implode(', ', $created));
        $this->command->warn(config('app.demo_password')
            ? '  Their password is DEMO_PASSWORD from .env.'
            : "  Their password, shown only now: $password");
        $this->command->warn('  Change it or remove these accounts before real users arrive.');
        $this->command->newLine();
    }
}
