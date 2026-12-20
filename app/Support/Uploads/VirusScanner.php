<?php

namespace App\Support\Uploads;

/** Checks an uploaded file for malware before anything keeps it (NFR-05). */
interface VirusScanner
{
    public function scan(string $path): ScanResult;

    /** A short name for the dashboard and logs, e.g. "ClamAV" or "Off". */
    public function name(): string;
}
