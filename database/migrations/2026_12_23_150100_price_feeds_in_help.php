<?php

use Database\Seeders\PagesSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * FR-34: the Help article on automatic prices, and a link to it from the team's content
 * guide where that sentence still reads as shipped.
 */
return new class extends Migration
{
    private const FIND = '- **Prices**: enter global prices with their date, basis and source; stale prices are flagged on the Overview.';

    private const PUT = '- **Prices**: enter global prices with their date, basis and source, or let a feed fetch them (see [Automatic prices](/help/team-price-feeds)); stale prices are flagged on the Overview.';

    public function up(): void
    {
        app(PagesSeeder::class)->run(); // adds only pages that are missing
        $this->swap(self::FIND, self::PUT);
    }

    public function down(): void
    {
        DB::table('pages')->where('slug', 'team-price-feeds')->delete();
        $this->swap(self::PUT, self::FIND);
    }

    private function swap(string $find, string $put): void
    {
        $body = DB::table('pages')->where('slug', 'team-content')->value('body');
        if (is_string($body) && substr_count($body, $find) === 1) {
            DB::table('pages')->where('slug', 'team-content')->update(['body' => str_replace($find, $put, $body)]);
        }
    }
};
