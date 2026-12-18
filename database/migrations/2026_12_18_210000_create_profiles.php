<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The professional network (FR-50 to FR-53). One table for people and
 * companies: `kind` says which. A person's photo is their account photo; a
 * company has a logo. Disciplines are `experts` list slugs (FR-54).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // the owner, or the company's admin
            $table->string('kind', 12); // individual, company
            $table->string('slug')->unique();
            $table->string('name', 120);
            $table->string('headline', 160)->nullable();
            $table->string('title', 120)->nullable(); // professional title, or the company's line of work
            $table->text('bio')->nullable();
            $table->json('disciplines')->nullable();
            $table->json('languages')->nullable();
            $table->unsignedSmallInteger('years_experience')->nullable(); // a company: years in operation
            $table->text('qualifications')->nullable();
            $table->text('certifications')->nullable();
            $table->text('memberships')->nullable();
            $table->text('projects')->nullable();
            $table->text('contribution')->nullable(); // "Contribution to Mining Communities and Professional Achievements"
            $table->string('fees', 300)->nullable();
            $table->string('availability', 12)->default('available'); // available, limited, unavailable
            $table->string('website')->nullable();
            $table->json('links')->nullable(); // representative work
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('changed_at')->nullable(); // edited while live: reviewed after the fact
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_note')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['user_id', 'kind']);
        });

        Schema::create('mineral_profile', function (Blueprint $table) {
            $table->foreignId('mineral_id')->constrained()->cascadeOnDelete();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->primary(['mineral_id', 'profile_id']);
        });

        Schema::create('district_profile', function (Blueprint $table) {
            $table->foreignId('district_id')->constrained()->cascadeOnDelete();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->primary(['district_id', 'profile_id']);
        });

        Schema::create('company_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('profiles')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('profiles')->cascadeOnDelete();
            $table->string('role', 80)->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['company_id', 'member_id']);
        });

        // FR-53: an enquiry is a question, or a request to hire.
        Schema::table('inquiries', function (Blueprint $table) {
            $table->string('intent', 10)->default('enquiry')->after('body');
        });
    }

    public function down(): void
    {
        Schema::table('inquiries', fn (Blueprint $table) => $table->dropColumn('intent'));
        Schema::dropIfExists('company_members');
        Schema::dropIfExists('district_profile');
        Schema::dropIfExists('mineral_profile');
        Schema::dropIfExists('profiles');
    }
};
