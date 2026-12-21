<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\KycFile;
use App\Support\Auditor;
use Symfony\Component\HttpFoundation\Response;

/** Decrypts one KYC file for a KYC officer (FR-112). Every opening is audited; nothing is cached. */
class KycFileController extends Controller
{
    public function __invoke(KycFile $file, Auditor $auditor): Response
    {
        abort_unless(auth()->user()->can('kyc.view'), 403);
        $auditor->record('kyc.file_opened', $file->check, ['file' => $file->kind]);
        $image = str_starts_with($file->mime, 'image/');

        return response($file->contents(), 200, [
            'Content-Type' => $file->mime,
            'Content-Disposition' => ($image || $file->mime === 'application/pdf' ? 'inline' : 'attachment').'; filename="'.$file->kind.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => __('no-store, private'),
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox",
        ]);
    }
}
