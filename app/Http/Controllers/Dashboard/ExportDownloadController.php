<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Export;
use App\Support\Auditor;
use App\Support\Format;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Download a finished background export (T-15): only by the person who asked
 * for it, only while they still hold the export permission, until it expires.
 * Downloads are audited.
 */
class ExportDownloadController extends Controller
{
    public function __invoke(Export $export, Auditor $auditor): StreamedResponse
    {
        $user = auth()->user();
        abort_unless($export->user_id === $user->id && $user->grant($export->permission) !== null, 403);
        abort_unless($export->isReady() && Storage::disk('local')->exists($export->path), 410);

        $export->forceFill(['downloaded_at' => now()])->save();
        $auditor->record('export.downloaded', $export, ['title' => ucfirst(str_replace('-', ' ', $export->name)).', '.Format::number($export->rows).' rows, '.strtoupper($export->format)]);

        return Storage::disk('local')->download($export->path, $export->fileName(), [
            'Content-Type' => $export->format === 'xlsx' ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' : 'text/csv; charset=UTF-8',
        ]);
    }
}
