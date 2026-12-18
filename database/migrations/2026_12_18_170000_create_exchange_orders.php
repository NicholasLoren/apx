<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Exchange orders (FR-73 to FR-76, docs/09-p2p-exchange.md step A): an order
 * from an offer, the terms each side proposed, the order chat, ratings, and
 * people a user has blocked. An order keeps a copy of the title, unit and
 * agreed terms, so it still reads correctly if the listing changes or goes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->string('type', 20)->default('exchange');
            $table->string('status', 30)->index();
            $table->foreignId('buyer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('seller_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('listing_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('unit', 20);
            $table->string('currency', 3);
            // The agreed terms, copied from the accepted proposal.
            $table->decimal('quantity', 16, 3)->nullable();
            $table->unsignedBigInteger('price_minor')->nullable();
            $table->unsignedBigInteger('total_minor')->nullable();
            $table->string('payment_method', 40)->nullable();
            $table->string('handover', 20)->nullable();
            $table->unsignedTinyInteger('inspection_days')->default(0);
            $table->text('terms')->nullable();
            $table->timestamp('agreed_at')->nullable();
            $table->timestamp('fulfilled_at')->nullable();
            $table->timestamp('inspection_ends_at')->nullable()->index();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason', 500)->nullable();
            $table->timestamp('disputed_at')->nullable();
            $table->foreignId('disputed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('dispute_reason')->nullable();
            $table->text('resolution')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('buyer_read_at')->nullable();
            $table->timestamp('seller_read_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['buyer_id', 'status']);
            $table->index(['seller_id', 'status']);
        });

        Schema::create('order_proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('quantity', 16, 3);
            $table->unsignedBigInteger('price_minor');
            $table->string('payment_method', 40);
            $table->string('handover', 20);
            $table->unsignedTinyInteger('inspection_days')->default(0);
            $table->text('terms')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('order_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // null: a system message
            $table->boolean('system')->default(false);
            $table->text('body');
            $table->json('flags')->nullable();
            $table->timestamp('reported_at')->nullable();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('report_reason', 500)->nullable();
            $table->timestamps();
            $table->index(['order_id', 'id']);
        });

        Schema::create('order_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rater_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('ratee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('stars');
            $table->string('comment', 1000)->nullable();
            $table->timestamps();
            $table->unique(['order_id', 'rater_id']);
            $table->index('ratee_id');
        });

        Schema::create('user_blocks', function (Blueprint $table) {
            $table->foreignId('blocker_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('blocked_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->primary(['blocker_id', 'blocked_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_blocks');
        Schema::dropIfExists('order_ratings');
        Schema::dropIfExists('order_messages');
        Schema::dropIfExists('order_proposals');
        Schema::dropIfExists('orders');
    }
};
