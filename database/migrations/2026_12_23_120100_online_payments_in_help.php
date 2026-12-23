<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * FR-80, D-35: the guides to paying and to money explain paying online through Pesapal,
 * and the privacy notice says what we keep about online payments and names Pesapal. Each sentence is
 * changed only where it still reads as shipped: edits made in Dashboard → Pages are kept.
 */
return new class extends Migration
{
    /** [slug, as shipped, updated] */
    private const UPDATES = [
        ['paying-for-services', '1. Pay by bank transfer, using the invoice number as the reference.
2. Our team records your payment when it arrives.
3. A **receipt** is then available on the invoice.', '1. Pay online: open the invoice and choose **Pay online**. You pay by card or bank on Pesapal\'s secure page; we never see your card details. When Pesapal confirms the money arrived, the invoice is marked paid and the receipt is emailed to you.
2. Or pay by bank transfer, using the invoice number as the reference. Our team records your payment when it arrives.
3. Either way, a **receipt** is then available on the invoice.

If you come back from Pesapal and the invoice still says *Waiting for payment*, do not pay again: Pesapal sometimes takes a few minutes to confirm.'],
        ['team-money', '- **Invoices**: when invoicing is on (Settings → Invoices), issue an invoice from a service order. Numbers run per year and are never reused. Record payments against it; a paid invoice gives a receipt. Void with a reason rather than delete.', '- **Invoices**: when invoicing is on (Settings → Invoices), issue an invoice from a service order. Numbers run per year and are never reused. Record payments against it; a paid invoice gives a receipt. Void with a reason rather than delete.
- **Online payments**: when Settings → Online payments is on, clients can pay an invoice through Pesapal. The invoice is marked paid by itself once Pesapal confirms the money and the amount matches. A payment that cannot settle the invoice (paid twice, a voided invoice, a different amount) shows in Reconciliation; refund it from the invoice, then approve the refund in the Pesapal merchant account.'],
        ['privacy', '| You use the site | A session cookie', '| You pay an invoice online | The amount, the invoice, and what Pesapal tells us: the payment method, a masked card or account number and the confirmation code. Your card details go to Pesapal, never to us | To take payment and keep accounts. Basis: contract and our legal duty to keep accounting records. |
| You use the site | A session cookie'],
        ['privacy', '- Google or X, only if you choose to sign in with them:', '- Pesapal, our payment service provider, only if you pay online: it takes the payment on its own page and receives your name, email and the amount.
- Google or X, only if you choose to sign in with them:'],
    ];

    public function up(): void
    {
        $this->swap(0, 1);
    }

    public function down(): void
    {
        $this->swap(1, 0);
    }

    private function swap(int $from, int $to): void
    {
        foreach (self::UPDATES as $u) {
            [$slug, $find, $put] = [$u[0], $u[$from + 1], $u[$to + 1]];
            $body = DB::table('pages')->where('slug', $slug)->value('body');
            // The new sentence contains the old one, so going up also checks it is not there yet.
            if (is_string($body) && substr_count($body, $find) === 1 && ($from === 1 || ! str_contains($body, $put))) {
                DB::table('pages')->where('slug', $slug)->update(['body' => str_replace($find, $put, $body)]);
            }
        }
    }
};
