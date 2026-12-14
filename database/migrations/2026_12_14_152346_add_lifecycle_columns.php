<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * T-12, D-10, FR-61, FR-111: suspended and trashed users, role requests, and
 * the consultation lifecycle.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('suspended_at')->nullable()->after('email_verified_at');
            $table->timestamp('last_seen_at')->nullable()->after('suspended_at');
            $table->softDeletes();
        });

        Schema::table('consultations', function (Blueprint $table) {
            // `status` (new) already exists from the create migration.
            $table->foreignId('assigned_to')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->timestamp('booked_for')->nullable()->after('assigned_to');
            $table->text('notes')->nullable()->after('booked_for');
            $table->softDeletes();
        });

        Schema::create('role_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 50);
            $table->text('note')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->string('reason', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_requests');
        Schema::table('consultations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_to');
            $table->dropColumn(['booked_for', 'notes', 'deleted_at']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['suspended_at', 'last_seen_at', 'deleted_at']);
        });
    }
};
