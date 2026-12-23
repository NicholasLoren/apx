<?php

use App\Enums\Role;
use App\Livewire\Dashboard\Settings as SettingsScreen;
use App\Support\Files\Disks;
use App\Support\Settings\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/** P0-16: an S3-compatible bucket for uploads, set by an admin. */
function bucketOn(): void
{
    app(Settings::class)->save(['storage.driver' => 'bucket', 'storage.bucket' => 'apx-files', 'storage.key' => 'KEY123', 'storage.secret' => 'shh',
        'storage.endpoint' => 'https://acc.r2.cloudflarestorage.com', 'storage.public_url' => 'https://files.example.test']);
}

it('keeps files on this server until an admin turns a configured bucket on', function () {
    expect(Disks::private())->toBe('local')->and(Disks::public())->toBe('public');
    app(Settings::class)->save(['storage.driver' => 'bucket']); // no bucket or keys yet
    expect(Disks::private())->toBe('local');

    bucketOn();
    expect(Disks::private())->toBe('bucket-private')->and(Disks::public())->toBe('bucket-public')
        ->and(config('filesystems.disks.bucket-private.bucket'))->toBe('apx-files')
        ->and(config('filesystems.disks.bucket-private.endpoint'))->toBe('https://acc.r2.cloudflarestorage.com')
        ->and(config('filesystems.disks.bucket-public.url'))->toBe('https://files.example.test/public')
        ->and(config('media-library.disk_name'))->toBe('bucket-public');
});

it('tests the bucket with a dummy upload from Settings → File storage', function () {
    $admin = userWithRole(Role::Admin);

    Livewire::actingAs($admin)->test(SettingsScreen::class, ['group' => 'storage'])
        ->call('testStorage')->assertSet('testResult.ok', false)->assertSee('Enter the bucket and access keys');
    bucketOn();
    Storage::fake('bucket-private'); // after saving: saving settings rebuilds the bucket disks
    Storage::fake('bucket-public');
    Livewire::actingAs($admin)->test(SettingsScreen::class, ['group' => 'storage'])
        ->call('testStorage')->assertSet('testResult.ok', true)->assertSee('The bucket works');
    expect(Storage::disk('bucket-private')->allFiles())->toBe([]);
});

it('sends new uploads to the bucket and moves older files there on request', function () {
    $fakes = fn () => array_map(fn ($d) => Storage::fake($d), ['bucket-private', 'bucket-public']);
    Storage::fake('local');
    Storage::fake('public');
    $pdf = fn ($name) => UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
    $listing = settingsListing();
    $old = $listing->addMedia($pdf('assay.pdf'))->toMediaCollection('documents');
    expect($old->disk)->toBe('local');

    bucketOn();
    $fakes();
    $new = $listing->fresh()->addMedia($pdf('assay-2.pdf'))->toMediaCollection('documents');
    expect($new->disk)->toBe('bucket-private');
    Storage::disk('bucket-private')->assertExists($new->getPathRelativeToRoot());

    $this->artisan('apx:storage:move --dry-run')->expectsOutputToContain('Would move 1 files')->assertSuccessful();
    expect($old->fresh()->disk)->toBe('local');
    $this->artisan('apx:storage:move')->expectsOutputToContain('Moved 1 files')->assertSuccessful();
    $old->refresh();
    expect($old->disk)->toBe('bucket-private');
    Storage::disk('bucket-private')->assertExists($old->getPathRelativeToRoot());
    Storage::disk('local')->assertMissing($old->getPathRelativeToRoot());
});
