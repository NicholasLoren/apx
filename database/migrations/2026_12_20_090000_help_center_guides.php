<?php

use Database\Seeders\PagesSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * FR-03: the Help Center explains every part of the platform, with a team
 * section only team members see. Adds the articles that are missing, and
 * brings the identity-check and paying-for-services drafts up to date
 * unless the team has edited them.
 */
return new class extends Migration
{
    private const UPDATES = [
        'identity-checks' => ['Before a listing can be submitted for review, sellers and the firms they list for will need to pass an identity check (KYC). Drafting a listing does not need one.

You will be asked for an identity document and, for a firm, its registration and mining or dealer licence. Our team reviews the documents and tells you the result. Documents are stored privately and seen only by the staff who check them.

This article will be completed when identity checks open.', 'When identity checks are on, you verify once, in **Dashboard → Verify your identity**. Our team may also require a verified identity before listings and profiles can be published.

## What you need

- **An identity document**: national ID, passport or driving licence.
- **Proof of address**: a bank statement from the last three months, a utility bill or an official letter.
- **A selfie**, so we can match you to the document.
- **For a firm**: its name, registration number and registration documents, and its mining or dealer licence number if it has one.

## What happens next

Our team reviews your documents and either verifies you, asks for more information (saying what to fix), or rejects the check with a reason. You can send a new check after that. Once verified, a badge shows your level: see [Verification levels](/help/verification-levels). We remind you before your document expires.

Documents are stored privately. Only the staff who check them can open them, and every opening is recorded.'],
        'paying-for-services' => ['Payments for APXTRACT services will be made in your dashboard against an accepted quote, with an invoice and a receipt for each payment.

APXTRACT does not hold money for private deals between buyers and sellers on the marketplace.

This article will be completed when online payments open. Until then, the quote you accept explains how to pay.', 'For work APXTRACT does for you, our team issues an **invoice** on your service order. It shows its number, the amount, any VAT, our bank details and the date to pay by.

1. Pay by bank transfer, using the invoice number as the reference.
2. Our team records your payment when it arrives.
3. A **receipt** is then available on the invoice.

Find your invoices on the service order and in **Dashboard → My money**. Open one to print it or save it as a PDF.

APXTRACT does not hold money for trades between buyers and sellers on the exchange: those are paid to the seller directly. See [Paying for an order](/help/paying-for-an-order).'],
    ];

    public function up(): void
    {
        app(PagesSeeder::class)->run();

        foreach (self::UPDATES as $slug => [$old, $new]) {
            DB::table('pages')->where('slug', $slug)->where('body', $old)->update(['body' => $new]);
        }
    }

    public function down(): void
    {
        foreach (self::UPDATES as $slug => [$old, $new]) {
            DB::table('pages')->where('slug', $slug)->where('body', $new)->update(['body' => $old]);
        }
    }
};
