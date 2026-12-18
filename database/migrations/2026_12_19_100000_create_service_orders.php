<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Service orders (FR-62, FR-70, FR-71): work a client asks for, from a
 * converted consultation, a package or an expert hire. Exchange trades keep
 * their own `orders` table (FR-73), since their steps and parties differ.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 16)->unique();
            $table->string('type', 20); // package, custom, marketplace, expert-hire, sourcing, pm
            $table->string('status', 20)->default('draft')->index();
            $table->string('title', 160);
            $table->text('requirements')->nullable();
            $table->foreignId('client_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('profile_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('consultation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('service_package_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('listing_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('price_minor')->nullable();
            $table->string('currency', 3)->nullable();
            $table->date('due_on')->nullable();
            $table->unsignedSmallInteger('revisions')->default(0);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 1000)->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['client_id', 'status']);
            $table->index(['assignee_id', 'status']);
        });

        // The order's timeline: steps, messages, deliveries and revision requests, kept with their files.
        Schema::create('service_order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 24); // message, step, delivery, revision
            $table->text('body');
            $table->timestamps();
        });

        // FR-71: the client's rating on approval. Public use only with consent.
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('profile_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('body');
            $table->boolean('public_consent')->default(false);
            $table->timestamps();
        });

        Schema::table('consultations', function (Blueprint $table) {
            $table->foreignId('service_order_id')->nullable()->after('status')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('consultations', fn (Blueprint $t) => $t->dropConstrainedForeignId('service_order_id'));
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('service_order_events');
        Schema::dropIfExists('service_orders');
    }
};
