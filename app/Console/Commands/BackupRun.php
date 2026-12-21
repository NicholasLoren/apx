<?php

namespace App\Console\Commands;

use App\Support\Backup\Backups;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('apx:backup {--scheduled : Run by the scheduler}')]
#[Description('Back up the database and uploaded files, encrypted (NFR-07)')]
class BackupRun extends Command
{
    public function handle(Backups $backups): int
    {
        $backup = $backups->run($this->option('scheduled') ? 'schedule' : 'command');

        if ($backup->status !== 'done') {
            $this->error('Backup failed: '.$backup->error);

            return self::FAILURE;
        }
        $this->info("Backed up to {$backup->path()} ({$backup->sizeLabel()}, {$backup->meta['files']} files).");
        if ($backup->error) {
            $this->warn($backup->error);
        }

        return self::SUCCESS;
    }
}
