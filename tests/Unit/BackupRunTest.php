<?php

/*
 * NFR-07: real backup runs against the test database. Here and not in Feature
 * because SQLite's VACUUM INTO cannot run inside the transaction RefreshDatabase
 * wraps each Feature test in; these tests migrate a fresh in-memory database instead.
 */

use App\Enums\Role;
use App\Models\Backup;
use App\Models\User;
use App\Notifications\BackupFailed;
use App\Support\Backup\Backups;
use App\Support\Backup\Cipher;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Artisan::call('migrate');
    $this->dir = storage_path('framework/testing/backup-'.uniqid());
    File::ensureDirectoryExists($this->dir.'/private/livewire-tmp');
    File::ensureDirectoryExists($this->dir.'/public/media/1');
    file_put_contents($this->dir.'/private/kyc.bin', 'secret upload');
    file_put_contents($this->dir.'/private/livewire-tmp/scratch.png', 'skip me');
    file_put_contents($this->dir.'/public/media/1/photo.webp', 'photo bytes');
    config([
        'backup.enabled' => true, 'backup.key' => Cipher::newKey(), 'backup.path' => $this->dir.'/out', 'backup.disk' => null,
        'backup.files' => ['private' => $this->dir.'/private', 'public' => $this->dir.'/public'],
    ]);
});

afterEach(fn () => File::deleteDirectory($this->dir));

it('backs up the database and uploads into one encrypted file that restores whole', function () {
    User::factory()->count(3)->create();

    $backup = app(Backups::class)->run('command');

    expect($backup->status)->toBe('done')->and($backup->error)->toBeNull()
        ->and($backup->meta)->toMatchArray(['driver' => 'sqlite', 'files' => 2])
        ->and(is_file($backup->path()))->toBeTrue()
        ->and(file_get_contents($backup->path()))->not->toContain('secret upload') // encrypted
        ->and(decoct(fileperms($backup->path()) & 0777))->toBe('600');

    $manifest = app(Backups::class)->unpack($backup->path(), $to = $this->dir.'/restored');
    expect($manifest['database']['file'])->toBe('database.sqlite')
        ->and(file_get_contents("$to/files/private/kyc.bin"))->toBe('secret upload')
        ->and(file_get_contents("$to/files/public/media/1/photo.webp"))->toBe('photo bytes')
        ->and(file_exists("$to/files/private/livewire-tmp/scratch.png"))->toBeFalse();

    $users = (new PDO("sqlite:$to/database.sqlite"))->query('select count(*) from users')->fetchColumn();
    expect((int) $users)->toBe(3);
});

it('refuses a backup that was changed, cut short or made with another key', function () {
    $backup = app(Backups::class)->run('command');
    $bytes = file_get_contents($backup->path());

    $try = function (string $content, ?string $key = null) {
        file_put_contents($file = $this->dir.'/bad.apxbak', $content);
        try {
            Cipher::decrypt($file, $this->dir.'/bad.tar', Cipher::key($key ?? config('backup.key')));

            return 'read';
        } catch (RuntimeException $e) {
            return $e->getMessage();
        }
    };

    $flipped = $bytes;
    $flipped[strlen($bytes) - 20] = chr(ord($flipped[strlen($bytes) - 20]) ^ 1);
    $damaged = __('This backup file is damaged, incomplete or was made with another key.');

    expect($try($bytes))->toBe('read')
        ->and($try($flipped))->toBe($damaged)
        ->and($try(substr($bytes, 0, -30)))->toBe($damaged)
        ->and($try($bytes.'extra'))->toBe($damaged)
        ->and($try($bytes, Cipher::newKey()))->toBe($damaged)
        ->and($try('not a backup at all'))->toBe(__('This is not an APXTRACT backup file.'));
});

it('fails loudly without a key and tells the people who look after backups', function () {
    Notification::fake();
    $admin = userWithRole(Role::Admin);
    $client = userWithRole(Role::Client);
    config(['backup.key' => null]);

    $backup = app(Backups::class)->run();

    expect($backup->status)->toBe('failed')->and($backup->error)->toContain('BACKUP_KEY')
        ->and(Backups::problems())->toContain(__('There is no backup yet.'));
    Notification::assertSentTo($admin, BackupFailed::class);
    Notification::assertNotSentTo($client, BackupFailed::class);
    expect(Artisan::call('apx:backup'))->toBe(1);
});

it('keeps a copy off-site, and removes backups after the kept days but never the newest good one', function () {
    Storage::fake('offsite');
    config(['backup.disk' => 'offsite', 'backup.keep_days' => 14]);

    $old = app(Backups::class)->run();
    expect($old->offsite)->toBeTrue();
    Storage::disk('offsite')->assertExists($old->file);

    // Alone, an old backup stays: it is the newest good one.
    $old->forceFill(['created_at' => now()->subDays(20)])->save();
    expect(app(Backups::class)->prune())->toBe(0);

    $new = app(Backups::class)->run();

    expect($old->refresh()->pruned_at)->not->toBeNull()
        ->and(file_exists($this->dir.'/out/'.$old->file))->toBeFalse()
        ->and($new->available())->toBeTrue();
    Storage::disk('offsite')->assertMissing($old->file);
    Storage::disk('offsite')->assertExists($new->file);
});

it('checks the newest backup can be read back, and unpacks one for a restore', function () {
    app(Backups::class)->run();

    expect(Artisan::call('apx:backup:restore', ['--check' => true]))->toBe(0)
        ->and(Artisan::output())->toContain('is readable');
    expect(Artisan::call('apx:backup:restore', ['--to' => $this->dir.'/r']))->toBe(0)
        ->and(file_exists($this->dir.'/r/database.sqlite'))->toBeTrue();

    config(['backup.key' => Cipher::newKey()]);
    expect(Artisan::call('apx:backup:restore', ['--check' => true]))->toBe(1);
});
