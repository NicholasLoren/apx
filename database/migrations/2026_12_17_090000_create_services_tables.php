<?php

use Database\Seeders\ServicesSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The services catalogue (FR-10 to FR-12) moves from sample PHP arrays into
 * the database, edited in Dashboard → Services. Two families (core, governance)
 * of offerings; each offering has ordered activities, packages, related
 * minerals and related standards. The starting catalogue is loaded here so
 * every install has the same pages; edits are kept on re-run.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('family', 20)->index();
            $table->string('slug', 80)->unique();
            $table->string('title', 120);
            $table->string('summary', 300);
            $table->text('body')->nullable();
            $table->string('icon', 40)->default('briefcase');
            $table->string('consultation_service', 40)->nullable(); // list_options 'services' slug the booking form preselects
            $table->json('standards')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('published')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('service_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->unsignedInteger('sort')->default(0);
        });

        Schema::create('service_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->json('scope');
            $table->string('duration', 80)->nullable();
            $table->unsignedBigInteger('price_minor')->nullable(); // null = "Quote" (FR-12)
            $table->char('currency', 3)->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('mineral_service', function (Blueprint $table) {
            $table->foreignId('mineral_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->primary(['mineral_id', 'service_id']);
        });

        // The booking form records the page it was sent from: service:{slug} can be longer than 40.
        Schema::table('consultations', function (Blueprint $table) {
            $table->string('source', 100)->default('home')->change();
        });

        app(ServicesSeeder::class)->run();
    }

    public function down(): void
    {
        Schema::table('consultations', function (Blueprint $table) {
            $table->string('source', 40)->default('home')->change();
        });
        Schema::dropIfExists('mineral_service');
        Schema::dropIfExists('service_packages');
        Schema::dropIfExists('service_activities');
        Schema::dropIfExists('services');
    }
};
