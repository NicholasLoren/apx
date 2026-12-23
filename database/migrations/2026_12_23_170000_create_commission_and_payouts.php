<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FR-83 commission, FR-84 payouts, FR-85 protected payment.
 *
 * - Orders and service orders keep the commission rule they were agreed under (`commission`, JSON),
 *   and its amount (`commission_minor`), so later changes in Settings never touch them.
 * - `commission_rates`: rates for one provider or one service category, overriding the default.
 * - Invoices can be for commission (`kind`), on an exchange or service order (`subject`).
 * - `payouts`: money APXTRACT holds and owes a seller or provider, until finance records it sent.
 * - Users keep the bank account they want payouts sent to, encrypted.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['orders', 'service_orders'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->json('commission')->nullable();
                $table->unsignedBigInteger('commission_minor')->nullable();
                $table->timestamp('commission_charged_at')->nullable();
            });
        }
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('released_at')->nullable(); // FR-85: held money released to the seller
        });

        Schema::create('commission_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('category', 40)->nullable(); // a service category slug
            $table->decimal('rate', 5, 2);
            $table->string('note', 255)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['provider_id', 'category']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->string('kind', 16)->default('service'); // service, commission
            $table->nullableMorphs('subject'); // the order a commission invoice is for
        });

        Schema::create('payouts', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 24)->unique();
            $table->morphs('payable'); // Order or ServiceOrder
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // the payee
            $table->char('currency', 3);
            $table->unsignedBigInteger('gross_minor'); // what APXTRACT received for the payee
            $table->unsignedBigInteger('commission_minor')->default(0); // deducted
            $table->unsignedBigInteger('amount_minor'); // to send
            $table->string('status', 16)->default('pending')->index(); // pending, sent, cancelled
            $table->timestamp('due_at')->nullable();
            $table->text('bank')->nullable(); // encrypted snapshot of the payee's bank details when sent
            $table->string('method', 40)->nullable();
            $table->string('sent_reference', 120)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason', 500)->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->text('payout_details')->nullable(); // encrypted JSON: bank, branch, account name, number, swift
            $table->timestamp('payout_details_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['payout_details', 'payout_details_at']));
        Schema::dropIfExists('payouts');
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropMorphs('subject');
            $table->dropColumn('kind');
        });
        Schema::dropIfExists('commission_rates');
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('released_at'));
        foreach (['orders', 'service_orders'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn(['commission', 'commission_minor', 'commission_charged_at']));
        }
    }
};
