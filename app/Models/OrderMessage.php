<?php

namespace App\Models;

use App\Support\Files\Disks;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * A message in an order's chat (FR-74). System messages record each step.
 * Files (photos, PDFs such as lab reports) sit on the private disk and are
 * served only to the parties and staff.
 */
class OrderMessage extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['system' => 'boolean', 'flags' => 'array', 'reported_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** What browsers record voice notes as: WebM or Ogg (Chrome, Firefox), MP4 (Safari). Audio-only WebM is often detected as video. */
    public const VOICE_TYPES = ['audio/webm', 'video/webm', 'audio/ogg', 'application/ogg', 'audio/mp4', 'video/mp4', 'audio/x-m4a', 'audio/mpeg', 'audio/wav', 'audio/x-wav'];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('files')->useDisk(Disks::private())
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'application/pdf', ...self::VOICE_TYPES]);
    }
}
