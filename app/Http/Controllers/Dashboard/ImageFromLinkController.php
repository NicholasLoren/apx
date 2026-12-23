<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Support\Files\RemoteImage;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * "From a link" in the image editor: fetch a photo from a public web address so the
 * person can crop and adjust it like one picked from their device. The photo comes
 * back as bytes for the editor only; nothing is stored until they upload it.
 */
class ImageFromLinkController extends Controller
{
    public function __invoke(Request $request): Response
    {
        abort_unless((bool) setting('uploads.photo_links'), 404);
        $request->validate(['url' => ['required', 'string', 'max:2000']]);

        try {
            $image = RemoteImage::fetch((string) $request->input('url'), (int) setting('uploads.photo_mb') * 1048576);
        } catch (RuntimeException $e) {
            return response($e->getMessage(), 422, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        return response($image['bytes'], 200, [
            'Content-Type' => $image['type'],
            'Content-Disposition' => 'inline; filename="'.$image['name'].'"',
            'X-File-Name' => rawurlencode($image['name']),
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'",
            'Cache-Control' => 'no-store',
        ]);
    }
}
