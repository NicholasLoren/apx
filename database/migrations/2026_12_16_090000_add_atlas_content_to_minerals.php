<?php

use Database\Seeders\MineralsSeeder;
use Database\Seeders\TaxonomySeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Atlas content moves from sample PHP arrays into the database (FR-20, FR-21),
 * edited in Dashboard → Atlas content. The planning-inventory rows are loaded
 * here so every install starts with the same atlas; edits are kept on re-run.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('minerals', function (Blueprint $table) {
            $table->json('districts')->nullable()->after('mineral_group_id');
            $table->string('resource')->nullable()->after('districts');
            $table->string('stage', 20)->default('exploration')->after('resource');
            $table->text('summary')->nullable()->after('stage');
            $table->string('source', 500)->nullable()->after('summary');
            $table->string('specimen', 40)->nullable()->after('source');
            $table->boolean('published')->default(true)->after('specimen');
            $table->foreignId('updated_by')->nullable()->after('sort')->constrained('users')->nullOnDelete();
        });

        app(TaxonomySeeder::class)->run();
        app(MineralsSeeder::class)->run();
    }

    public function down(): void
    {
        Schema::table('minerals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('updated_by');
            $table->dropColumn(['districts', 'resource', 'stage', 'summary', 'source', 'specimen', 'published']);
        });
    }
};
