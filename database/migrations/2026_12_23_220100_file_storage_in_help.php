<?php

use Database\Seeders\PagesSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** P0-16: the admin guide to file storage, linked from the settings guide. */
return new class extends Migration
{
    private const SHIPPED = '- **Backups**: every night the database and all uploaded files are saved in one encrypted file, kept for 14 days unless your host set another period. The screen shows each backup, warns when one failed or is overdue, and has **Back up now**. The people who look after backups get an email if one fails. Downloading a backup needs its own permission, and every download is recorded.';

    private const UPDATED = '- **Backups**: every night the database and all uploaded files are saved in one encrypted file, kept for 14 days unless your host set another period. The screen shows each backup, warns when one failed or is overdue, and has **Back up now**. The people who look after backups get an email if one fails. Downloading a backup needs its own permission, and every download is recorded.
- **File storage**: uploads are kept on this server until an admin sets an S3-compatible bucket. See [File storage](/help/team-file-storage).';

    public function up(): void
    {
        app(PagesSeeder::class)->run(); // adds only the articles that are missing
        $this->swap(self::SHIPPED, self::UPDATED);
    }

    public function down(): void
    {
        DB::table('pages')->where('slug', 'team-file-storage')->delete();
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
