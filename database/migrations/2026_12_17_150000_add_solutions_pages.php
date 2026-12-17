<?php

use Database\Seeders\PagesSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The project management and expert sourcing copy (FR-90, FR-100) moves from
 * code into the CMS (FR-122). The seeder only adds pages that are missing,
 * so this creates those two and leaves every other page as staff left it.
 */
return new class extends Migration
{
    public function up(): void
    {
        app(PagesSeeder::class)->run();
    }

    public function down(): void
    {
        DB::table('pages')->whereIn('slug', ['project-management', 'expert-sourcing'])->delete();
    }
};
