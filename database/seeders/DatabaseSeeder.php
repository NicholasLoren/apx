<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use App\Support\Locations\Reconciler;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RolesAndPermissionsSeeder::class, TaxonomySeeder::class, MineralsSeeder::class, UgandaLocationsSeeder::class]);
        app(Reconciler::class)->run(); // T-23: regions, duplicates, newer districts

        // Local development accounts only. Production admins are created with
        // `php artisan apx:make-admin --super`. Every password is "password".
        if (app()->environment('local')) {
            foreach ([
                'super@apxtract.test' => ['Local Super Admin', Role::SuperAdmin],
                'admin@apxtract.test' => ['Local Admin', Role::Admin],
                'staff@apxtract.test' => ['Local Staff', Role::Staff],
                'client@apxtract.test' => ['Local Client', Role::Client],
                'lister@apxtract.test' => ['Local Lister', Role::Lister],
            ] as $email => [$name, $role]) {
                $user = User::firstOrCreate(['email' => $email], ['name' => $name, 'password' => 'password']);
                $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now()])->save(); // not mass assignable
                $user->syncRoles(array_unique([Role::Client->value, $role->value]));
            }
            $this->call(DemoListingsSeeder::class);
        }
    }
}
