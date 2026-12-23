<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Help on identity checks and on paying for services was held back until those parts opened.
 * They now show by themselves when an admin turns the part on (Page::FEATURE_ARTICLES), so
 * they are published; the services guide no longer says APXTRACT never holds trade money.
 */
return new class extends Migration
{
    private const OLD = 'APXTRACT does not hold money for trades between buyers and sellers on the exchange: those are paid to the seller directly. See [Paying for an order](/help/paying-for-an-order).';

    private const NEW = 'Orders on the exchange are paid differently: see [Paying for an order](/help/paying-for-an-order).';

    public function up(): void
    {
        DB::table('pages')->whereIn('slug', ['identity-checks', 'paying-for-services'])->whereNull('published_at')->update(['published_at' => now()]);
        $body = DB::table('pages')->where('slug', 'paying-for-services')->value('body');
        if (is_string($body) && substr_count($body, self::OLD) === 1) {
            DB::table('pages')->where('slug', 'paying-for-services')->update([
                'body' => str_replace(self::OLD, self::NEW, $body),
                'summary' => 'How invoices and receipts work for APXTRACT services, and how to pay online or by bank.',
            ]);
        }
    }

    public function down(): void
    {
        $body = DB::table('pages')->where('slug', 'paying-for-services')->value('body');
        if (is_string($body) && substr_count($body, self::NEW) === 1) {
            DB::table('pages')->where('slug', 'paying-for-services')->update(['body' => str_replace(self::NEW, self::OLD, $body)]);
        }
    }
};
