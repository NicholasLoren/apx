<?php

namespace App\Console\Commands;

use App\Support\Backup\Cipher;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('apx:backup:key')]
#[Description('Print a new BACKUP_KEY for .env (NFR-07)')]
class BackupKey extends Command
{
    public function handle(): int
    {
        $this->line(Cipher::newKey());
        $this->newLine();
        $this->line('Put it in .env as BACKUP_KEY and keep a copy somewhere safe off this server.');
        $this->line('Backups made with a key can only be read with that key: if you change it, keep the old one for 14 days.');

        return self::SUCCESS;
    }
}
