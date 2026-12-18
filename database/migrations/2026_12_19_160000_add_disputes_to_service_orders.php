<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** FR-72: a party disputes a service order; staff record the outcome. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_orders', function (Blueprint $table) {
            $table->timestamp('disputed_at')->nullable();
            $table->foreignId('disputed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('dispute_reason')->nullable();
            $table->string('dispute_outcome', 16)->nullable(); // refund, part-refund, none
            $table->unsignedBigInteger('dispute_refund_minor')->nullable();
            $table->text('dispute_decision')->nullable();
            $table->timestamp('dispute_settled_at')->nullable();
            $table->foreignId('dispute_settled_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('service_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dispute_settled_by');
            $table->dropConstrainedForeignId('disputed_by');
            $table->dropColumn(['disputed_at', 'dispute_reason', 'dispute_outcome', 'dispute_refund_minor', 'dispute_decision', 'dispute_settled_at']);
        });
    }
};
