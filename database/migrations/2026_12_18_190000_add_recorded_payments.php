<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Recorded payment for exchange orders (FR-86, D-31). Buyers pay sellers by
 * bank transfer or card, outside APXTRACT; the order records the seller's
 * payment details, the buyer's proof and the seller's confirmation. The
 * `payments` table is the one planned for FR-80: a payment partner (FR-85)
 * will add rows with its own `psp` later. Mobile money is taken out (D-31).
 */
return new class extends Migration
{
    private const DROPPED = ['mtn-momo', 'airtel-money'];

    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->morphs('payable');
            $table->string('psp', 30)->default('manual'); // manual: recorded by the parties
            $table->string('method', 40);
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3);
            $table->string('status', 20); // sent, confirmed, not_received, refunded
            $table->string('psp_ref', 120)->nullable(); // the bank or card reference the payer gives
            $table->date('paid_on')->nullable();
            $table->text('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // who paid
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->text('reject_reason')->nullable();
            $table->json('raw')->nullable(); // a partner's payload, later
            $table->timestamps();
            $table->index(['psp', 'psp_ref']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->text('payment_details')->nullable()->after('terms'); // the seller's bank or card payment instructions
            $table->timestamp('payment_details_at')->nullable()->after('payment_details');
            $table->timestamp('pay_by')->nullable()->after('agreed_at');
            $table->timestamp('paid_at')->nullable()->after('pay_by'); // the seller confirmed the money arrived
        });

        // No mobile money (D-31): out of the list and off every offer.
        DB::table('list_options')->where('list', 'payment-methods')->whereIn('slug', self::DROPPED)->delete();
        DB::table('listings')->whereNotNull('payment_methods')->orderBy('id')->each(function ($row) {
            $methods = json_decode((string) $row->payment_methods, true) ?: [];
            $kept = array_values(array_diff($methods, self::DROPPED));
            if ($kept !== $methods) {
                DB::table('listings')->where('id', $row->id)->update(['payment_methods' => $kept ? json_encode($kept) : null]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['payment_details', 'payment_details_at', 'pay_by', 'paid_at']));
        Schema::dropIfExists('payments');
    }
};
