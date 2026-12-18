<?php

use Database\Seeders\ListOptionsSeeder;
use Database\Seeders\ServicesSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * FR-14: each offering belongs to one of the owner's 16 categories, a
 * `service-categories` dropdown list. The starting offerings get theirs here;
 * offerings staff added stay without one until someone picks it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->string('category', 40)->nullable()->after('family')->index(); // list_options 'service-categories' slug
        });

        app(ListOptionsSeeder::class)->run();

        foreach (ServicesSeeder::CATEGORIES as $slug => $category) {
            DB::table('services')->where('slug', $slug)->update(['category' => $category]);
        }
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn('category');
        });
        DB::table('list_options')->where('list', 'service-categories')->delete();
        cache()->forget('apx.list.service-categories');
    }
};
