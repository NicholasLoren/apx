<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Consultation;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/** Files sent with a consultation request (FR-60): private; the client and the team with access get them. */
class ConsultationFileController extends Controller
{
    public function __invoke(Consultation $consultation, string $uuid): Response
    {
        abort_unless(auth()->user()->mayOn('consultations.view', $consultation), 404);
        $media = $consultation->media()->where('uuid', $uuid)->where('collection_name', 'files')->firstOrFail();
        $image = str_starts_with((string) $media->mime_type, 'image/');

        return Storage::disk($media->disk)->response($media->getPathRelativeToRoot(), $media->name.'.'.$media->extension, [
            'Content-Type' => $media->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ], $image ? 'inline' : 'attachment');
    }
}
