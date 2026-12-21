<?php

use App\Enums\Role;
use App\Jobs\RunBackup;
use App\Livewire\Dashboard\Backups;
use App\Models\AuditLog;
use App\Models\Backup;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

/** NFR-07: Dashboard → Backups. The runs themselves are tested in tests/Unit/BackupRunTest.php. */
beforeEach(function () {
    config(['backup.enabled' => true, 'backup.path' => $this->dir = storage_path('framework/testing/backups-'.uniqid())]);
    File::ensureDirectoryExists($this->dir);
});

afterEach(fn () => File::deleteDirectory($this->dir));

function goodBackup(string $dir): Backup
{
    file_put_contents("$dir/apxtract-test-1.apxbak", 'encrypted bytes');

    return Backup::create(['file' => 'apxtract-test-1.apxbak', 'size' => 15, 'status' => 'done', 'finished_at' => now(),
        'meta' => ['driver' => 'mysql', 'files' => 12, 'database_bytes' => 2048]]);
}

it('shows backups to admins only, with what is wrong with the set-up', function () {
    config(['backup.key' => null]);
    goodBackup($this->dir);

    $this->actingAs(userWithRole(Role::Admin))->get(route('dashboard.backups'))->assertOk()
        ->assertSee(__('Back up now'))->assertSee('BACKUP_KEY is not set')->assertSee(__('Database (:size) and :count files', ['size' => '2 KB', 'count' => '12']))
        ->assertDontSee(route('dashboard.backups.download', 1)); // admins cannot download by default

    $this->actingAs(userWithRole(Role::Staff))->get(route('dashboard.backups'))->assertForbidden();
    $this->actingAs(userWithRole(Role::Client))->get(route('dashboard.backups'))->assertForbidden();
});

it('starts a backup in the background, one at a time, and audits it', function () {
    Queue::fake();
    $admin = userWithRole(Role::Admin);

    Livewire::actingAs($admin)->test(Backups::class)->call('backUpNow');
    Queue::assertPushed(RunBackup::class, fn ($job) => $job->by->is($admin));
    expect(AuditLog::where('action', 'backup.started')->where('actor_id', $admin->id)->exists())->toBeTrue();

    Backup::create(['status' => 'running']);
    Livewire::actingAs($admin)->test(Backups::class)->call('backUpNow')->assertDispatched('toast', message: __('A backup is already running.'));
    Queue::assertPushed(RunBackup::class, 1);

    Livewire::actingAs(userWithRole(Role::Staff))->test(Backups::class)->assertForbidden();
});

it('lets only those with the download permission take a backup file, audited', function () {
    $backup = goodBackup($this->dir);

    $this->actingAs(userWithRole(Role::Admin))->get(route('dashboard.backups.download', $backup))->assertForbidden();

    $super = userWithRole(Role::SuperAdmin);
    $this->actingAs($super)->get(route('dashboard.backups'))->assertSee(route('dashboard.backups.download', $backup));
    $this->actingAs($super)->get(route('dashboard.backups.download', $backup))->assertOk()->assertDownload('apxtract-test-1.apxbak');
    expect(AuditLog::where('action', 'backup.downloaded')->where('actor_id', $super->id)->exists())->toBeTrue();

    $backup->update(['pruned_at' => now()]);
    $this->actingAs($super)->get(route('dashboard.backups.download', $backup))->assertStatus(410);
});

it('marks a run that never finished as failed', function () {
    $stuck = Backup::create(['status' => 'running']);
    $stuck->forceFill(['created_at' => now()->subHours(4)])->save();
    config(['backup.key' => null]); // the new run fails fast; the stuck one is closed first

    app(App\Support\Backup\Backups::class)->run();

    expect($stuck->refresh()->status)->toBe('failed')->and($stuck->error)->toBe(__('Stopped before it finished.'));
});
