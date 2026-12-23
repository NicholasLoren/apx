<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderMessage;
use App\Models\Payment;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\Response;

/**
 * Files in an order chat (FR-74) and the printable agreement (FR-73). Files
 * sit on the private disk; only the parties and staff who may see the order
 * get them.
 */
class OrderFileController extends Controller
{
    public function file(Order $order, string $uuid): Response
    {
        abort_unless($order->visibleTo(auth()->user()), 404);
        // Chat files, and payment proof (FR-86).
        $media = Media::where('uuid', $uuid)->where(fn ($q) => $q
            ->where(fn ($q) => $q->where('model_type', (new OrderMessage)->getMorphClass())->whereIn('model_id', $order->messages()->select('id')))
            ->orWhere(fn ($q) => $q->where('model_type', (new Payment)->getMorphClass())->whereIn('model_id', $order->payments()->select('id')))
        )->firstOrFail();

        // Photos and voice notes play in the page; other files download.
        $image = str_starts_with((string) $media->mime_type, 'image/') || $media->getCustomProperty('voice');

        return Storage::disk($media->disk)->response($media->getPathRelativeToRoot(), $media->name.'.'.$media->extension, [
            'Content-Type' => $media->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ], $image ? 'inline' : 'attachment');
    }

    public function agreement(Order $order): View
    {
        abort_unless($order->visibleTo(auth()->user()) && $order->agreed_at, 404);

        return view('dashboard.order-agreement', ['order' => $order->load('buyer', 'seller', 'listing', 'payments')]);
    }
}
