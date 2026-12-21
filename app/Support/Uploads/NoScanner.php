<?php

namespace App\Support\Uploads;

/** UPLOAD_SCAN=none: no scan. Settings → Uploads warns admins while this is in use. */
final class NoScanner implements VirusScanner
{
    public function scan(string $path): ScanResult
    {
        return ScanResult::clean();
    }

    public function name(): string
    {
        return __('Off');
    }
}
