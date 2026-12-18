<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sourcing briefs (FR-101): staff write down what a client needs, attach
 * candidate profiles, and share the shortlist with that client only. The
 * client accepts or rejects each with a comment and hires from it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sourcing_briefs', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 16)->unique();
            $table->foreignId('client_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('consultation_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 160);
            $table->text('brief');
            $table->string('status', 16)->default('draft'); // draft, shared, closed
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('shared_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sourcing_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sourcing_brief_id')->constrained()->cascadeOnDelete();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('note', 1000)->nullable(); // why the team suggests them
            $table->string('decision', 16)->default('pending'); // pending, accepted, rejected
            $table->string('comment', 1000)->nullable(); // the client's
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('service_order_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['sourcing_brief_id', 'profile_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sourcing_candidates');
        Schema::dropIfExists('sourcing_briefs');
    }
};
