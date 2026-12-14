<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Uganda's administrative units: district > county > sub-county > parish > village
 * (D-14). Seeded from kusaasira/uganda-geo by UgandaLocationsSeeder; `source_id`
 * is the package's id, so seeding again only adds what is missing. Units added by
 * staff (e.g. a new district) have no source_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('source_id')->nullable()->unique();
            $table->string('slug', 60)->unique();
            $table->string('name', 100)->unique();
            $table->string('region', 20)->nullable()->index();
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->timestamps();
        });

        Schema::create('counties', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('source_id')->nullable()->unique();
            $table->foreignId('district_id')->constrained()->restrictOnDelete();
            $table->string('name', 100)->index();
            $table->timestamps();
        });

        Schema::create('sub_counties', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('source_id')->nullable()->unique();
            $table->foreignId('county_id')->constrained()->restrictOnDelete();
            $table->string('name', 100)->index();
            $table->timestamps();
        });

        Schema::create('parishes', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('source_id')->nullable()->unique();
            $table->foreignId('sub_county_id')->constrained()->restrictOnDelete();
            $table->string('name', 100)->index();
            $table->timestamps();
        });

        Schema::create('villages', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('source_id')->nullable()->unique();
            $table->foreignId('parish_id')->constrained()->restrictOnDelete();
            $table->string('name', 100)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('villages');
        Schema::dropIfExists('parishes');
        Schema::dropIfExists('sub_counties');
        Schema::dropIfExists('counties');
        Schema::dropIfExists('districts');
    }
};
