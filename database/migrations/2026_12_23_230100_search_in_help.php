<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** T-22: the settings guide explains connecting Meilisearch. */
return new class extends Migration
{
    private const SHIPPED = '- **File storage**: uploads are kept on this server until an admin sets an S3-compatible bucket. See [File storage](/help/team-file-storage).';

    private const UPDATED = '- **File storage**: uploads are kept on this server until an admin sets an S3-compatible bucket. See [File storage](/help/team-file-storage).
- **Search**: the site searches its own database. For a large catalogue, an admin can connect a Meilisearch server in **Settings → Search**: enter its address and key, **Test the connection**, **Rebuild the index now**, then choose Meilisearch. The index is rebuilt within five minutes of any change, and at least every {search.rebuild_hours} hours. If Meilisearch stops answering, the site searches the database for five minutes and tries again.';

    public function up(): void
    {
        $this->swap(self::SHIPPED, self::UPDATED);
    }

    public function down(): void
    {
        $this->swap(self::UPDATED, self::SHIPPED);
    }

    private function swap(string $find, string $put): void
    {
        $body = DB::table('pages')->where('slug', 'team-settings')->value('body');
        if (is_string($body) && substr_count($body, $find) === 1 && ! str_contains($body, $put)) {
            DB::table('pages')->where('slug', 'team-settings')->update(['body' => str_replace($find, $put, $body)]);
        }
    }
};
