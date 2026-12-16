<?php

use Database\Seeders\ListOptionsSeeder;
use Database\Seeders\PricesSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Prices move from a PHP array into the database, edited in Dashboard → Prices
 * (FR-30, FR-31). Each row is the price on one day, so the 30-day change and
 * the trend line come from real history.
 *
 * Dropdown lists that were PHP constants (price units, consultation services,
 * reasons to send a listing back) become editable in Settings → Dropdown lists.
 * Mineral groups and listing types already have tables; they gain `hidden` so
 * a value in use can leave the dropdowns without breaking old records.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('list_options', function (Blueprint $table) {
            $table->id();
            $table->string('list', 40);
            $table->string('slug', 40);
            $table->string('name');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('hidden')->default(false);
            $table->timestamps();
            $table->unique(['list', 'slug']);
            $table->index(['list', 'sort']);
        });

        foreach (['mineral_groups', 'listing_types'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->boolean('hidden')->default(false)->after('sort'));
        }

        Schema::create('prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mineral_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 18, 4);
            $table->string('unit', 40);
            $table->date('recorded_on');
            $table->string('source')->nullable();
            $table->boolean('sample')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['mineral_id', 'recorded_on']);
        });

        app(ListOptionsSeeder::class)->run();
        app(PricesSeeder::class)->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('prices');
        foreach (['mineral_groups', 'listing_types'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('hidden'));
        }
        Schema::dropIfExists('list_options');
    }
};
