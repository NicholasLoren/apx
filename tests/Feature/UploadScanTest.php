<?php

use App\Enums\Role;
use App\Livewire\Account\Avatar;
use App\Models\AuditLog;
use App\Notifications\UploadBlocked;
use App\Support\Settings\Settings;
use App\Support\Uploads\ClamAv;
use App\Support\Uploads\ScanResult;
use App\Support\Uploads\UploadGuard;
use App\Support\Uploads\VirusScanner;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Symfony\Component\Process\Process;

/** The EICAR test string: harmless, and every scanner reports it. Built here so no file holds it whole. */
function eicar(): string
{
    return 'X5O!P%@AP[4\PZX54(P^)7CC)7}$'.'EICAR-STANDARD-ANTIVIRUS-TEST-FILE!$H+H*';
}

/** Runs tests/Fixtures/fake-clamd.php on a free port and returns its socket address. */
function fakeClamd(): string
{
    $probe = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int) substr(strrchr(stream_socket_get_name($probe, false), ':'), 1);
    fclose($probe);

    $process = new Process([PHP_BINARY, base_path('tests/Fixtures/fake-clamd.php'), (string) $port]);
    $process->start();
    $process->waitUntil(fn ($type, $out) => str_contains($out, 'ready'));
    test()->clamd = $process;

    return "tcp://127.0.0.1:$port";
}

function withScanner(ScanResult $result): void
{
    app()->instance(VirusScanner::class, new class($result) implements VirusScanner
    {
        public function __construct(private ScanResult $result) {}

        public function scan(string $path): ScanResult
        {
            return $this->result;
        }

        public function name(): string
        {
            return 'Test';
        }
    });
}

function tempFile(string $bytes): string
{
    $path = tempnam(sys_get_temp_dir(), 'apx-test-');
    file_put_contents($path, $bytes);

    return $path;
}

afterEach(function () {
    if (isset($this->clamd)) {
        $this->clamd->stop(0);
    }
});

it('streams files to clamd and reads its verdict (NFR-05)', function () {
    $clamav = new ClamAv(fakeClamd(), 5, chunk: 1024);

    expect($clamav->ping())->toBeTrue()
        ->and($clamav->scan(tempFile('An assay report'))->isClean())->toBeTrue();

    // The test string after 40 KB of padding: found only if every chunk arrives in order.
    $infected = $clamav->scan(tempFile(str_repeat('a', 40_000).eicar()));
    expect($infected->isInfected())->toBeTrue()->and($infected->detail)->toBe('Eicar-Test-Signature');

    $tooBig = $clamav->scan(tempFile('TOO-BIG'));
    expect($tooBig->status)->toBe('failed')->and($tooBig->detail)->toContain('size limit exceeded');
});

it('reports a scanner it cannot reach as a failure, never as clean', function () {
    $clamav = new ClamAv('tcp://127.0.0.1:1', 1);

    expect($clamav->scan(tempFile('x'))->status)->toBe('failed')
        ->and($clamav->ping())->toBeFalse()
        ->and($clamav->parse(null)->status)->toBe('failed')
        ->and($clamav->parse('stream: OK')->isClean())->toBeTrue();
});

it('scans every form upload before the form sees it', function () {
    app(Settings::class)->applyToConfig();

    expect(config('livewire.temporary_file_upload.rules'))->toContain('clean');
});

it('refuses an infected upload, keeps nothing, records it and tells the team', function () {
    Notification::fake();
    $admin = userWithRole(Role::Admin);
    $user = userWithRole(Role::Client);
    withScanner(ScanResult::infected('Eicar-Test-Signature'));

    Livewire::actingAs($user)->test(Avatar::class)
        ->set('photo', UploadedFile::fake()->image('me.jpg', 800, 600))
        ->assertHasErrors(['photo'])
        ->assertSee(UploadGuard::INFECTED);

    expect($user->fresh()->getFirstMedia('avatar'))->toBeNull();
    $log = AuditLog::where('action', 'upload.blocked')->sole();
    expect($log->actor_id)->toBe($user->id)
        ->and($log->meta)->toMatchArray(['file' => 'me.jpg', 'signature' => 'Eicar-Test-Signature', 'scanner' => 'Test']);
    Notification::assertSentTo($admin, UploadBlocked::class);
    Notification::assertNotSentTo($user, UploadBlocked::class);
    expect((new UploadBlocked($log))->toArray($admin)['url'])->toContain('/dashboard/audit');
});

it('refuses uploads it could not scan, unless told to let them through', function () {
    $user = userWithRole(Role::Client);
    withScanner(ScanResult::failed('ClamAV is not reachable.'));

    Livewire::actingAs($user)->test(Avatar::class)
        ->set('photo', UploadedFile::fake()->image('me.jpg', 800, 600))
        ->assertHasErrors(['photo'])
        ->assertSee(UploadGuard::UNCHECKED);
    expect($user->fresh()->getFirstMedia('avatar'))->toBeNull()
        ->and(AuditLog::where('action', 'upload.blocked')->exists())->toBeFalse();

    config(['uploads.scan.fail_open' => true]);
    Livewire::actingAs($user)->test(Avatar::class)
        ->set('photo', UploadedFile::fake()->image('me.jpg', 800, 600))
        ->assertHasNoErrors();
    expect($user->fresh()->getFirstMedia('avatar'))->not->toBeNull();
});

it('checks the scanner from the command line', function () {
    config(['uploads.scan.driver' => 'clamav', 'uploads.scan.clamav.socket' => fakeClamd(), 'uploads.scan.clamav.timeout' => 5]);
    $this->artisan('apx:uploads:check')->expectsOutputToContain('ClamAV is working.')->assertSuccessful();

    config(['uploads.scan.clamav.socket' => 'tcp://127.0.0.1:1', 'uploads.scan.clamav.timeout' => 1]);
    $this->artisan('apx:uploads:check')->assertFailed();
});

it('tells admins on Settings → Uploads whether files are scanned', function () {
    $admin = userWithRole(Role::Admin);

    $this->actingAs($admin)->get(route('dashboard.settings.group', 'uploads'))
        ->assertOk()->assertSee('Uploaded files are not scanned for viruses');

    withScanner(ScanResult::clean());
    $this->actingAs($admin)->get(route('dashboard.settings.group', 'uploads'))
        ->assertOk()->assertSee('scanned for viruses with Test')->assertDontSee('are not scanned');
});
