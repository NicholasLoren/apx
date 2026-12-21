<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\Backup;
use App\Support\Auditor;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Download a backup file (NFR-07), to keep a copy off the server. It holds
 * all the platform's data, encrypted with BACKUP_KEY: only people with
 * system.backupsDownload (nobody but super admins by default), and audited.
 */
class BackupDownloadController extends Controller
{
    public function __invoke(Backup $backup, Auditor $auditor): BinaryFileResponse
    {
        abort_unless(auth()->user()->can(Permission::SystemBackupsDownload->value), 403);
        abort_unless($backup->available(), 410);

        $auditor->record('backup.downloaded', $backup, ['file' => $backup->file, 'size' => $backup->size]);

        return response()->download($backup->path(), $backup->file, ['Content-Type' => 'application/octet-stream'])->setPrivate();
    }
}
