<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * FR-60: the consultation guide mentions the new phone number and files.
 * Changed only if it still reads as shipped: edits made in Dashboard → Pages are kept.
 */
return new class extends Migration
{
    /** slug => [as shipped, updated] */
    private const UPDATES = [
        'book-a-consultation' => [
            0 => 'You can ask for help from any [service page](/services) or from [Book a consultation](/book). You do not need an account.

1. Give your name and work email.
2. Choose what you need. On a service page this is already chosen for you.
3. Choose the kind of professional you need, if you know.
4. Describe the project: the mineral, the district and what you want to achieve.
5. Pick a date and time, and whether to meet online or in person. This is a request: your time is fixed once we confirm it.

A coordinator in Kampala reads every request and calls or emails you within one working day. If you are signed in, you can follow the request in your dashboard under **My consultations**.',
            1 => 'You can ask for help from any [service page](/services) or from [Book a consultation](/book). You do not need an account.

1. Give your name and work email, and a phone number if you would rather we call.
2. Choose what you need. On a service page this is already chosen for you.
3. Choose the kind of professional you need, if you know.
4. Describe the project: the mineral, the district and what you want to achieve.
5. Attach files if you have them: reports, licences, maps or photos, up to 5 PDFs or images of up to {uploads.document_mb} MB each. Only our team and you can open them.
6. Pick a date and time, and whether to meet online or in person. This is a request: your time is fixed once we confirm it.

A coordinator in Kampala reads every request and calls or emails you within one working day. If you are signed in, you can follow the request in your dashboard under **My consultations**.',
        ],
    ];

    public function up(): void
    {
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
