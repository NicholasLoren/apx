<?php

use Database\Seeders\PagesSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** FR-80: the Payments screen guide; photos from a link in the listing photo guide. */
return new class extends Migration
{
    private const SWAPS = [
        ['listing-media', 'You can crop and adjust each one as you add it. The first photo is the cover.', 'Choose them from your device, or choose **Or use a photo from a link** and paste the address of a photo on a public website (only photos you have the right to use). You can crop and adjust each one as you add it. The first photo is the cover.'],
        ['team-money', 'refund it from the invoice, then approve the refund in the Pesapal merchant account.', 'refund it from the invoice, then approve the refund in the Pesapal merchant account. Every payment, and where it stands with Pesapal, is in Dashboard → Payments: see [Payments](/help/team-payments).'],
    ];

    public function up(): void
    {
        app(PagesSeeder::class)->run(); // adds only the articles that are missing
        foreach (self::SWAPS as [$slug, $old, $new]) {
            $this->swap($slug, $old, $new);
        }
    }

    public function down(): void
    {
        DB::table('pages')->where('slug', 'team-payments')->delete();
        foreach (self::SWAPS as [$slug, $old, $new]) {
            $this->swap($slug, $new, $old);
        }
    }

    private function swap(string $slug, string $find, string $put): void
    {
        $body = DB::table('pages')->where('slug', $slug)->value('body');
        if (is_string($body) && substr_count($body, $find) === 1 && ! str_contains($body, $put)) {
            DB::table('pages')->where('slug', $slug)->update(['body' => str_replace($find, $put, $body)]);
        }
    }
};
