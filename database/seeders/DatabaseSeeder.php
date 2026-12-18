<?php

namespace Database\Seeders;

use App\Support\Locations\Reconciler;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RolesAndPermissionsSeeder::class, TaxonomySeeder::class, UgandaLocationsSeeder::class]);
        app(Reconciler::class)->run(); // T-23: regions, duplicates, newer districts
        // After the districts, so minerals link to them (FR-22).
        $this->call([MineralsSeeder::class, ServicesSeeder::class]);

        // Demo accounts and content: always locally, on a server only with APP_DEMO=true.
        // Real admins are created with `php artisan apx:make-admin --super`.
        if (app()->environment('local') || config('app.demo')) {
            $this->call(DemoSeeder::class);
        }
    }
}
