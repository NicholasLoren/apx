<?php

use Database\Seeders\PagesSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** FR-123: the team guide to news sources, and the content guide points to it. */
return new class extends Migration
{
    private const SHIPPED = '- **Mineral news**: write a summary in our own words with its source; it shows once someone with the publish permission publishes it.';

    private const UPDATED = '- **Mineral news**: write a summary in our own words with its source, or rewrite a draft imported from a news source (see [News sources](/help/team-news-sources)); it shows once someone with the publish permission publishes it.';

    public function up(): void
    {
        app(PagesSeeder::class)->run(); // adds only the articles that are missing
        $this->swap(self::SHIPPED, self::UPDATED);
    }

    public function down(): void
    {
        DB::table('pages')->where('slug', 'team-news-sources')->delete();
        $this->swap(self::UPDATED, self::SHIPPED);
    }

    private function swap(string $find, string $put): void
    {
        $body = DB::table('pages')->where('slug', 'team-content')->value('body');
        if (is_string($body) && substr_count($body, $find) === 1 && ! str_contains($body, $put)) {
            DB::table('pages')->where('slug', 'team-content')->update(['body' => str_replace($find, $put, $body)]);
        }
    }
};
