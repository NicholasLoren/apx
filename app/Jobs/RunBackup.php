<?php

namespace App\Jobs;

use App\Models\User;
use App\Support\Backup\Backups;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** "Back up now" on Dashboard → Backups (NFR-07). One at a time. */
class RunBackup implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 3600;

    public int $uniqueFor = 3600;

    public function __construct(public ?User $by = null) {}

    public function handle(Backups $backups): void
    {
        $backups->run('manual', $this->by);
    }
}
