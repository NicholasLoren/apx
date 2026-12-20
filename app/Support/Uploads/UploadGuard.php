<?php

namespace App\Support\Uploads;

use App\Models\Consultation;
use App\Notifications\UploadBlocked;
use App\Support\Auditor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * The `clean` validation rule (NFR-05). It runs on every file uploaded to any
 * form, in Livewire's temporary-upload check, before a component sees it
 * (see Settings::applyToConfig). An infected file is refused, recorded in the
 * audit log and reported to the team. If the scanner cannot answer, the file
 * is refused too, unless config('uploads.scan.fail_open') says otherwise.
 */
final class UploadGuard
{
    public const INFECTED = 'This file looks unsafe, so we did not accept it. If you think that is wrong, contact us.';

    public const UNCHECKED = 'We could not check this file for viruses just now. Try again in a few minutes.';

    public function __construct(private VirusScanner $scanner, private Auditor $auditor) {}

    /** @return string|null the message to show, or null if the file may be kept */
    public function check(mixed $file): ?string
    {
        if (! $file instanceof UploadedFile || ! is_file((string) $file->getRealPath())) {
            return null; // `file` and `required` report these
        }
        $result = $this->scanner->scan($file->getRealPath());
        if ($result->isClean()) {
            return null;
        }

        $meta = [
            'file' => Str::limit($file->getClientOriginalName(), 120),
            'size' => $file->getSize(),
            'scanner' => $this->scanner->name(),
        ];
        if ($result->isInfected()) {
            $meta['signature'] = $result->detail;
            Log::warning('Upload refused: malware found', $meta);
            $log = $this->auditor->record('upload.blocked', null, $meta);
            foreach (Consultation::team() as $member) {
                if ($member->can('audit.browse')) {
                    $member->notify(new UploadBlocked($log));
                }
            }

            return self::INFECTED;
        }

        Log::error('Upload not scanned: '.$result->detail, $meta);

        return config('uploads.scan.fail_open') ? null : self::UNCHECKED;
    }
}
