<?php

use Database\Seeders\PagesSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * FR-83, FR-84, FR-85: Help on protected payment, payouts, fees and commission, and the team's
 * guide; the guides to paying, to My money and to money for the team point to them; the privacy
 * notice says what we keep for payouts. Each sentence changes only where it still reads as shipped.
 */
return new class extends Migration
{
    /** [slug, as shipped, updated] */
    private const UPDATES = [
        ['paying-for-an-order', 'APXTRACT does not hold the money: you pay the seller directly, by the method you agreed (bank transfer, card or letter of credit).', 'There are two ways to pay. If the order shows **Pay online**, you can pay APXTRACT by card or bank on Pesapal\'s page, and we hold the money until you confirm receipt: see [Protected payment](/help/protected-payment). Otherwise you pay the seller directly, by the method you agreed (bank transfer, card or letter of credit), as below.'],
        ['my-money', 'Each line links to its order. APXTRACT does not hold money for trades between buyers and sellers, so there is no balance to withdraw.', '- **Payouts to you**: money APXTRACT held for you, from buyers who paid online or clients who paid our invoice, and when it was sent. Add the bank account payouts go to under **Where payouts go**: see [Getting paid](/help/payouts).

Each line links to its order. Fees, when there are any, are explained in [Fees and commission](/help/fees-and-commission).'],
        ['privacy', '| You pay an invoice online | The amount, the invoice, and what Pesapal tells us:', '| You receive payouts | The bank account you give for payouts (name, bank, branch, account number, SWIFT code), stored encrypted, and each payout we send | To pay you what we hold for you, and keep accounts. Basis: contract and our legal duty to keep accounting records. |
| You pay an invoice or an exchange order online | The amount, the invoice or order, and what Pesapal tells us:'],
        ['team-money', '- **Reports**: figures by month, quarter or year, including the exchange.', '- **Commission**: set in Settings → Commission (rates by kind of trade, who pays, when it is due, how it is collected). See [Commission, held payments and payouts](/help/team-commission-payouts).
- **Payouts**: money held for sellers and providers, released when their order is complete. Send each from the bank, then record it in Dashboard → Payouts.
- **Reports**: figures by month, quarter or year, including the exchange.'],
    ];

    private const ARTICLES = ['protected-payment', 'payouts', 'fees-and-commission', 'team-commission-payouts'];

    public function up(): void
    {
        app(PagesSeeder::class)->run(); // adds only the articles that are missing
        $this->swap(0, 1);
    }

    public function down(): void
    {
        DB::table('pages')->whereIn('slug', self::ARTICLES)->delete();
        $this->swap(1, 0);
    }

    private function swap(int $from, int $to): void
    {
        foreach (self::UPDATES as $u) {
            [$slug, $find, $put] = [$u[0], $u[$from + 1], $u[$to + 1]];
            $body = DB::table('pages')->where('slug', $slug)->value('body');
            if (is_string($body) && substr_count($body, $find) === 1 && ($from === 1 || ! str_contains($body, $put))) {
                DB::table('pages')->where('slug', $slug)->update(['body' => str_replace($find, $put, $body)]);
            }
        }
    }
};
