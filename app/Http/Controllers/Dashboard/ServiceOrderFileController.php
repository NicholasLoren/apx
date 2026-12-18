<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderEvent;
use App\Support\Work\ServiceOrders;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\Response;

/** Files on a service order's timeline (FR-70): private; only the parties and the team get them. */
class ServiceOrderFileController extends Controller
{
    public function __invoke(ServiceOrder $order, string $uuid, ServiceOrders $orders): Response
    {
        abort_unless($orders->canSee(auth()->user(), $order), 404);
        $media = Media::where('uuid', $uuid)->where('model_type', (new ServiceOrderEvent)->getMorphClass())
            ->whereIn('model_id', $order->events()->select('id'))->firstOrFail();
        $image = str_starts_with((string) $media->mime_type, 'image/');

        return Storage::disk($media->disk)->response($media->getPathRelativeToRoot(), $media->name.'.'.$media->extension, [
            'Content-Type' => $media->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ], $image ? 'inline' : 'attachment');
    }
}
