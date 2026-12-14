<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Marketplace (MOD-05, docs/05-data-model.md): minerals for commodity tags,
 * listings with intents and tags, and enquiries (FR-40 to FR-45).
 * Photos, video and reports live in the media table (Spatie media library).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('minerals', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('formula')->nullable();
            $table->foreignId('mineral_group_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('listing_type_id')->constrained()->restrictOnDelete();
            $table->foreignId('district_id')->nullable()->constrained()->nullOnDelete();
            $table->string('slug')->unique();
            $table->string('title', 120);
            $table->text('body');
            $table->json('specs')->nullable(); // type-specific details (FR-40); not `attributes`, which Eloquent reserves
            $table->unsignedBigInteger('price_minor')->nullable();
            $table->char('currency', 3)->nullable();
            $table->string('price_unit', 20)->nullable();
            $table->string('contact_preference', 20)->default('enquiry');
            $table->string('status', 20)->default('draft')->index();
            $table->string('rejection_reason', 1000)->nullable();
            $table->foreignId('moderated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            Schema::table('listings', fn (Blueprint $table) => $table->fullText(['title', 'body']));
        }

        Schema::create('listing_intents', function (Blueprint $table) {
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->string('intent', 20);
            $table->primary(['listing_id', 'intent']);
            $table->index('intent');
        });

        Schema::create('listing_mineral', function (Blueprint $table) {
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('mineral_id')->constrained()->restrictOnDelete();
            $table->primary(['listing_id', 'mineral_id']);
        });

        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->morphs('subject');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 30)->nullable();
            $table->text('body');
            $table->string('status', 20)->default('new')->index();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiries');
        Schema::dropIfExists('listing_mineral');
        Schema::dropIfExists('listing_intents');
        Schema::dropIfExists('listings');
        Schema::dropIfExists('minerals');
    }
};
