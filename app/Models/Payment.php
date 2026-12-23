<?php

namespace App\Models;

use App\Support\Files\Disks;
use App\Support\Format;
use App\Support\Lists\Lists;
use App\Support\Strings\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * A payment for an order. `psp` manual (FR-86): the buyer paid the seller by
 * bank or card outside APXTRACT and recorded it with proof; the seller
 * confirms it arrived. A payment partner (FR-85) will add its own rows later.
 * Kept for good with the order (D-30).
 */
class Payment extends Model implements HasMedia
{
    use InteractsWithMedia;

    #[Translatable]
    public const STATUSES = ['sent' => 'Sent, waiting for the seller', 'confirmed' => 'Received', 'not_received' => 'Not received', 'refunded' => 'Refunded'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['paid_on' => 'date', 'confirmed_at' => 'datetime', 'rejected_at' => 'datetime', 'raw' => 'array'];
    }

    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by')->withTrashed();
    }

    public function amount(): string
    {
        return Format::money($this->amount_minor, $this->currency);
    }

    public function methodName(): string
    {
        return $this->method === 'pesapal' ? __('Online, through Pesapal') : (Lists::name('payment-methods', $this->method) ?? $this->method);
    }

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->status] ?? $this->status);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('proof')->useDisk(Disks::private())
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'application/pdf']);
    }
}
