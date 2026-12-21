<?php

namespace App\Support\Backup;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Backup;
use App\Models\User;
use App\Notifications\BackupFailed;
use FilesystemIterator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PharData;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Daily encrypted backups (NFR-07). One run makes one file holding the
 * database dump, the uploaded files and a manifest, as a tar that Cipher
 * gzips and encrypts with BACKUP_KEY. It is kept in config('backup.path')
 * for keep_days, with a copy on backup.disk when one is set. A failed run
 * is logged and told to everyone who looks after backups.
 */
class Backups
{
    public const MANIFEST = 'manifest.json';

    /** Back up now. Returns the run, done or failed; never throws. */
    public function run(string $trigger = 'schedule', ?User $by = null): Backup
    {
        // A run killed part-way (server restart, time limit) never finished: say so.
        Backup::where('status', 'running')->where('created_at', '<', now()->subHours(3))
            ->update(['status' => 'failed', 'error' => __('Stopped before it finished.'), 'finished_at' => now()]);
        $backup = Backup::create(['trigger' => $trigger, 'user_id' => $by?->id]);
        $lock = Cache::lock('apx-backup', 3600);
        $work = storage_path('framework/backup-'.Str::random(12));

        try {
            if (! $lock->get()) {
                throw new RuntimeException(__('Another backup is running. Try again when it has finished.'));
            }
            $key = Cipher::key(config('backup.key'));
            File::ensureDirectoryExists($work, 0700);
            File::ensureDirectoryExists(config('backup.path'), 0700);

            [$dump, $driver] = $this->dumpDatabase($work);
            $tar = $work.'/backup.tar';
            $count = $this->archive($tar, $dump, $driver);

            $name = Str::slug(config('app.name')).'-'.now()->format('Y-m-d-His').'-'.$backup->id.'.apxbak'; // the id keeps two runs in one second apart
            $target = rtrim(config('backup.path'), '/').'/'.$name;
            Cipher::encrypt($tar, $target.'.part', $key);
            rename($target.'.part', $target);
            @chmod($target, 0600);

            $backup->update([
                'file' => $name, 'size' => filesize($target), 'status' => 'done', 'finished_at' => now(),
                'meta' => ['driver' => $driver, 'files' => $count, 'database_bytes' => filesize($dump)],
            ]);
            $this->prune();

            // The backup is good on this server even if the second copy fails: record that and tell people.
            try {
                $backup->update(['offsite' => $this->copyOffsite($target, $name)]);
            } catch (Throwable $e) {
                $backup->update(['error' => __('Kept on this server, but the off-site copy failed: :error', ['error' => Str::limit($e->getMessage(), 500)])]);
                $this->report($backup, $e);
            }
        } catch (Throwable $e) {
            $backup->update(['status' => 'failed', 'error' => Str::limit($e->getMessage(), 1000), 'finished_at' => now()]);
            $this->report($backup, $e);
        } finally {
            $lock->release();
            File::deleteDirectory($work);
            if (isset($target) && is_file($target.'.part')) {
                @unlink($target.'.part');
            }
        }

        return $backup->refresh();
    }

    /**
     * Decrypt a backup and unpack it into $to: database.sql (or database.sqlite),
     * files/… and the manifest. Returns the manifest. Restoring the data into the
     * live site is left to a person (docs/07-deployment.md), on purpose.
     */
    public function unpack(string $file, string $to): array
    {
        $key = Cipher::key(config('backup.key'));
        File::ensureDirectoryExists($to, 0700);
        $tar = $to.'/.backup-'.Str::random(8).'.tar';

        try {
            Cipher::decrypt($file, $tar, $key);
            (new PharData($tar))->extractTo($to, null, true);
        } finally {
            @unlink($tar);
        }

        $manifest = json_decode((string) @file_get_contents($to.'/'.self::MANIFEST), true);
        if (! is_array($manifest)) {
            throw new RuntimeException(__('The backup has no manifest.'));
        }

        return $manifest;
    }

    private function report(Backup $backup, Throwable $e): void
    {
        Log::error('Backup problem', ['backup' => $backup->id, 'error' => $e->getMessage()]);
        foreach (self::keepers() as $user) {
            $user->notify(new BackupFailed($backup));
        }
    }

    /** Remove backups older than keep_days, here and off-site. The newest good backup always stays. */
    public function prune(): int
    {
        $keep = Backup::lastGood()?->id;
        $old = Backup::where('status', 'done')->whereNull('pruned_at')->where('id', '!=', $keep)
            ->where('created_at', '<', now()->subDays(max(1, (int) config('backup.keep_days'))))->get();

        foreach ($old as $backup) {
            if ($path = $backup->path()) {
                @unlink($path);
            }
            if ($backup->offsite && ($disk = config('backup.disk'))) {
                try {
                    Storage::disk($disk)->delete($backup->file);
                } catch (Throwable $e) {
                    Log::warning('Could not remove an off-site backup', ['file' => $backup->file, 'error' => $e->getMessage()]);
                }
            }
            $backup->update(['pruned_at' => now()]);
        }

        return $old->count();
    }

    /** People told when a backup fails: those who may see the backups screen. */
    public static function keepers()
    {
        try {
            return User::whereNull('suspended_at')
                ->where(fn ($q) => $q->permission(Permission::SystemBackups->value)->orWhereHas('roles', fn ($r) => $r->where('name', Role::SuperAdmin->value)))
                ->get();
        } catch (PermissionDoesNotExist) {
            return collect(); // permissions not seeded yet
        }
    }

    /** What is wrong with the set-up, for the backups screen. @return list<string> */
    public static function problems(): array
    {
        $problems = [];
        try {
            Cipher::key(config('backup.key'));
        } catch (RuntimeException) {
            $problems[] = __('BACKUP_KEY is not set, so no backup can be made. Run php artisan apx:backup:key, put the key in .env, and keep a copy somewhere safe off the server.');
        }
        if (! config('backup.enabled')) {
            $problems[] = __('Daily backups are switched off (BACKUP_ENABLED=false).');
        }
        $last = Backup::lastGood();
        if (config('backup.enabled') && (! $last || $last->created_at->lt(now()->subHours(26)))) {
            $problems[] = $last ? __('The last good backup is from :when. The daily backup should have run since.', ['when' => $last->created_at->diffForHumans()])
                : __('There is no backup yet.');
        }

        return $problems;
    }

    /** @return array{0: string, 1: string} the dump's path and the database driver */
    private function dumpDatabase(string $work): array
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();

        if ($driver === 'sqlite') {
            // VACUUM INTO writes a consistent copy, even of a database in use (or in memory).
            $path = $work.'/database.sqlite';
            $connection->statement('VACUUM INTO ?', [$path]);

            return [$path, $driver];
        }

        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            throw new RuntimeException(__('Backups support MySQL, MariaDB and SQLite, not :driver.', ['driver' => $driver]));
        }

        $config = $connection->getConfig();
        $path = $work.'/database.sql';
        // The password goes in a private options file, never on the command line.
        $options = $work.'/my.cnf';
        $quote = fn ($v) => '"'.addcslashes((string) $v, '\\"').'"';
        file_put_contents($options, "[client]\nuser={$quote($config['username'] ?? '')}\npassword={$quote($config['password'] ?? '')}\n"
            .(! empty($config['unix_socket']) ? "socket={$quote($config['unix_socket'])}\n" : "host={$quote($config['host'] ?? '127.0.0.1')}\nport={$quote($config['port'] ?? 3306)}\n"));
        @chmod($options, 0600);

        // --no-tablespaces: shared hosting users lack the PROCESS privilege it would need.
        $process = new Process([config('backup.mysqldump'), '--defaults-extra-file='.$options, '--single-transaction', '--quick',
            '--no-tablespaces', '--routines', '--default-character-set=utf8mb4', '--result-file='.$path, $config['database']]);
        $process->setTimeout(3600)->run();
        @unlink($options);

        if (! $process->isSuccessful() || ! is_file($path) || filesize($path) === 0) {
            throw new RuntimeException(__('The database dump failed: :error', ['error' => trim($process->getErrorOutput()) ?: __('mysqldump gave no output')]));
        }

        return [$path, $driver];
    }

    /** Write the tar: database, uploaded files, manifest. Returns the number of files. */
    private function archive(string $tar, string $dump, string $driver): int
    {
        $phar = new PharData($tar);
        $phar->startBuffering();
        $phar->addFile($dump, basename($dump));
        $count = 0;

        foreach (config('backup.files') as $label => $dir) {
            if (! is_dir($dir)) {
                continue;
            }
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($dir) + 1));
                if (! $file->isFile() || $this->excluded($relative)) {
                    continue;
                }
                $phar->addFile($file->getPathname(), "files/{$label}/{$relative}");
                $count++;
            }
        }

        $phar->addFromString(self::MANIFEST, json_encode([
            'app' => config('app.name'), 'url' => config('app.url'), 'created_at' => now()->toIso8601String(),
            'database' => ['driver' => $driver, 'file' => basename($dump), 'name' => DB::connection()->getDatabaseName()],
            'files' => $count, 'folders' => array_keys(config('backup.files')),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $phar->stopBuffering();

        return $count;
    }

    private function excluded(string $relative): bool
    {
        foreach (config('backup.exclude') as $skip) {
            if ($relative === $skip || str_starts_with($relative, rtrim($skip, '/').'/')) {
                return true;
            }
        }

        return str_starts_with(basename($relative), '.'); // .gitignore and the like
    }

    private function copyOffsite(string $path, string $name): bool
    {
        if (! ($disk = config('backup.disk'))) {
            return false;
        }
        $stream = fopen($path, 'rb');
        try {
            if (! Storage::disk($disk)->writeStream($name, $stream)) {
                throw new RuntimeException(__('The copy to the :disk disk failed.', ['disk' => $disk]));
            }
        } finally {
            is_resource($stream) && fclose($stream);
        }

        return true;
    }
}
