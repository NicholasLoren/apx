<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RolesAndPermissionsSeeder::class, TaxonomySeeder::class, UgandaLocationsSeeder::class]);

        // Local development accounts only. Production admins are created with
        // `php artisan apx:make-admin`.
        if (app()->environment('local')) {
            User::firstOrCreate(
                ['email' => 'admin@apxtract.test'],
                ['name' => 'Local Admin', 'password' => 'password', 'email_verified_at' => now()],
            )->syncRoles([Role::Admin->value]);

            User::firstOrCreate(
                ['email' => 'client@apxtract.test'],
                ['name' => 'Local Client', 'password' => 'password', 'email_verified_at' => now()],
            )->syncRoles([Role::Client->value]);
        }
    }
}
