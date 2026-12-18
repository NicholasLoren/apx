<?php

use Database\Seeders\ListOptionsSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FR-48: the trading terms of an offer (docs/09-p2p-exchange.md, step A).
 * Quantities are in the listing's unit (`price_unit`), which orderable
 * listings now always have, priced or not. Pausing stops new orders without
 * taking the listing down. Adds the payment-method and equipment-category
 * dropdown lists.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->decimal('quantity', 16, 3)->nullable()->after('price_unit');
            $table->decimal('min_order', 16, 3)->nullable()->after('quantity');
            $table->decimal('max_order', 16, 3)->nullable()->after('min_order');
            $table->boolean('negotiable')->default(false)->after('max_order');
            $table->json('payment_methods')->nullable()->after('negotiable');
            $table->json('fulfilment')->nullable()->after('payment_methods');
            $table->string('fulfilment_note', 500)->nullable()->after('fulfilment');
            $table->timestamp('paused_at')->nullable()->after('published_at');
        });

        app(ListOptionsSeeder::class)->run();
    }

    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->dropColumn(['quantity', 'min_order', 'max_order', 'negotiable', 'payment_methods', 'fulfilment', 'fulfilment_note', 'paused_at']);
        });
    }
};
