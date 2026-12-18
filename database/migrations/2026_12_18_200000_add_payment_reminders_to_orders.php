<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** FR-86: when the buyer was reminded to pay, and when the pay-by date was marked as passed, so each is sent once. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('payment_reminded_at')->nullable()->after('paid_at');
            $table->timestamp('payment_overdue_at')->nullable()->after('payment_reminded_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['payment_reminded_at', 'payment_overdue_at']));
    }
};
