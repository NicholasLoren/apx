<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FR-80, D-35: payments made online through Pesapal. One row per attempt to pay; Pesapal's
 * answer (status, method, confirmation code) is copied here each time we ask for it.
 * Kept with the invoice as the record of the money (accounting records).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('online_payments', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique(); // our id at Pesapal (merchant reference)
            $table->morphs('payable'); // an invoice now; exchange orders later
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // who started it
            $table->string('provider', 20)->default('pesapal');
            $table->string('environment', 10); // sandbox, live
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3);
            $table->string('tracking_id', 100)->nullable()->unique(); // Pesapal's OrderTrackingId
            $table->string('status', 12)->default('pending'); // pending, completed, failed, reversed
            $table->string('method', 60)->nullable(); // as Pesapal names it: Visa, Mastercard …
            $table->string('account', 60)->nullable(); // masked card or account, as Pesapal gives it
            $table->string('confirmation_code', 100)->nullable();
            $table->unsignedBigInteger('paid_minor')->nullable(); // what Pesapal says was paid
            $table->char('paid_currency', 3)->nullable();
            $table->string('problem', 255)->nullable(); // why it could not be applied, or Pesapal's error
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('applied_at')->nullable(); // when the invoice was marked paid from it
            $table->timestamp('checked_at')->nullable();
            $table->unsignedBigInteger('refund_minor')->nullable();
            $table->timestamp('refund_requested_at')->nullable();
            $table->foreignId('refund_requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('refund_note', 255)->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('online_payments');
    }
};
