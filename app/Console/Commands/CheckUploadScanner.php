<?php

namespace App\Console\Commands;

use App\Support\Uploads\VirusScanner;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

#[Signature('apx:uploads:check')]
#[Description('Check that the virus scanner passes a clean file and catches the EICAR test file (NFR-05)')]
class CheckUploadScanner extends Command
{
    public function handle(VirusScanner $scanner): int
    {
        if (config('uploads.scan.driver') === 'none') {
            $this->warn('Virus scanning is off (UPLOAD_SCAN=none). Use it only for local development.');

            return app()->isProduction() ? self::FAILURE : self::SUCCESS;
        }

        // The EICAR test string, the industry's harmless "virus", built here so no file in the repo carries it.
        $eicar = 'X5O!P%@AP[4\PZX54(P^)7CC)7}$'.'EICAR-STANDARD-ANTIVIRUS-TEST-FILE!$H+H*';
        $problems = [];
        foreach (['clean' => 'APXTRACT upload check', 'eicar' => $eicar] as $kind => $bytes) {
            $path = tempnam(sys_get_temp_dir(), 'apx-scan-');
            file_put_contents($path, $bytes);
            $result = $scanner->scan($path);
            @unlink($path);

            $ok = $kind === 'clean' ? $result->isClean() : $result->isInfected();
            $this->line(sprintf('%s %s file: %s%s', $ok ? '✓' : '✗', $kind === 'clean' ? 'Clean' : 'EICAR test', $result->status, $result->detail ? " ($result->detail)" : ''));
            if (! $ok) {
                $problems[] = "$kind: $result->status ".($result->detail ?? '');
            }
        }

        if ($problems) {
            Log::error('Upload virus scanner check failed', ['scanner' => $scanner->name(), 'problems' => $problems]);
            $this->error('The scanner is not working: uploads are being refused until it is fixed.');

            return self::FAILURE;
        }
        $this->info($scanner->name().' is working.');

        return self::SUCCESS;
    }
}
