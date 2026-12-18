<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** FR-13: services offered by verified professionals and companies, approved by staff before they are public. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete(); // the catalogue service it falls under
            $table->string('slug', 140);
            $table->string('title', 140);
            $table->text('scope');
            $table->text('deliverables');
            $table->text('information_needed')->nullable();
            $table->string('duration', 80)->nullable();
            $table->unsignedBigInteger('price_minor')->nullable(); // null = quote
            $table->string('currency', 3)->nullable();
            $table->string('status', 16)->default('draft')->index(); // draft, pending, published, rejected
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('review_note', 1000)->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['profile_id', 'slug']);
        });

        Schema::table('service_orders', function (Blueprint $table) {
            $table->foreignId('provider_service_id')->nullable()->after('service_package_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('service_orders', fn (Blueprint $t) => $t->dropConstrainedForeignId('provider_service_id'));
        Schema::dropIfExists('provider_services');
    }
};
