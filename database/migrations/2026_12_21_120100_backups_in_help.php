<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * NFR-07: the team guide to settings mentions Dashboard → Backups.
 * Changed only if it still reads as shipped: edits made in Dashboard → Pages are kept.
 */
return new class extends Migration
{
    /** slug => [as shipped, updated] */
    private const UPDATES = [
        'team-settings' => [
            0 => '- **Settings**: every adjustable value, grouped (general, uploads, exchange, identity checks, invoices, notifications and more), each with a hint. Lists such as districts, standards, payment methods and document kinds are edited under Settings too.
- **Audit log**: a read-only record of every staff action and every money, identity, vetting, mines and dispute decision. Filter and export it.
- **Trash**: deleted users, consultations, listings and pages wait here for a set number of days before they are removed for good. People with the restore permission can bring them back until then.',
            1 => '- **Settings**: every adjustable value, grouped (general, uploads, exchange, identity checks, invoices, notifications and more), each with a hint. Lists such as districts, standards, payment methods and document kinds are edited under Settings too.
- **Audit log**: a read-only record of every staff action and every money, identity, vetting, mines and dispute decision. Filter and export it.
- **Trash**: deleted users, consultations, listings and pages wait here for a set number of days before they are removed for good. People with the restore permission can bring them back until then.
- **Backups**: every night the database and all uploaded files are saved in one encrypted file, kept for 14 days unless your host set another period. The screen shows each backup, warns when one failed or is overdue, and has **Back up now**. The people who look after backups get an email if one fails. Downloading a backup needs its own permission, and every download is recorded.',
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
