<?php

namespace App\Console\Commands;

use App\Models\Backup;
use App\Support\Backup\Backups;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Throwable;

#[Signature('apx:backup:restore {file=latest : A backup file, or "latest"} {--to= : Folder to unpack into} {--check : Only check that the backup can be read, then delete the unpacked copy}')]
#[Description('Decrypt and unpack a backup, to restore from it or to test it (NFR-07)')]
class BackupRestore extends Command
{
    public function handle(Backups $backups): int
    {
        $file = $this->argument('file');
        if ($file === 'latest') {
            $file = Backup::lastGood()?->path();
            if (! $file) {
                $this->error('There is no backup on this server.');

                return self::FAILURE;
            }
        }
        if (! is_file($file)) {
            $this->error("No such file: {$file}");

            return self::FAILURE;
        }

        $to = $this->option('to') ?: storage_path('restore/'.pathinfo($file, PATHINFO_FILENAME));
        if (is_dir($to) && ! File::isEmptyDirectory($to)) {
            $this->error("{$to} is not empty. Choose another folder with --to.");

            return self::FAILURE;
        }

        try {
            $manifest = $backups->unpack($file, $to);
        } catch (Throwable $e) {
            File::deleteDirectory($to);
            Log::error('Backup check failed', ['file' => $file, 'error' => $e->getMessage()]);
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $db = $manifest['database'] ?? [];
        $dump = $to.'/'.($db['file'] ?? 'database.sql');
        if (! is_file($dump) || filesize($dump) === 0) {
            File::deleteDirectory($to);
            $this->error('The backup has no database dump.');

            return self::FAILURE;
        }

        $this->info("Backup of {$manifest['app']} from {$manifest['created_at']} is readable: database ".basename($dump).", {$manifest['files']} files.");
        if ($this->option('check')) {
            File::deleteDirectory($to);

            return self::SUCCESS;
        }

        $this->line("Unpacked into {$to}. Nothing in the live site has changed. To restore (docs/07-deployment.md):");
        $this->line(($db['driver'] ?? '') === 'sqlite'
            ? "  copy {$dump} over the database file named in DB_DATABASE"
            : "  mysql -u <user> -p <database> < {$dump}");
        foreach ($manifest['folders'] ?? [] as $folder) {
            $this->line("  copy {$to}/files/{$folder}/ into storage/app/{$folder}/");
        }
        $this->line("Then delete {$to}: it holds personal data, unencrypted.");

        return self::SUCCESS;
    }
}
