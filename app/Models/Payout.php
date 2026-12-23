<?php

namespace App\Models;

use App\Support\Format;
use App\Support\Strings\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

/**
 * Money APXTRACT holds and owes a seller or provider (FR-84, FR-85): the payment it
 * received for them, less commission. Finance sends it by bank and records it here.
 */
class Payout extends Model
{
    #[Translatable]
    public const STATUSES = ['pending' => 'To send', 'sent' => 'Sent', 'cancelled' => 'Cancelled'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['due_at' => 'datetime', 'sent_at' => 'datetime', 'bank' => 'encrypted:array'];
    }

    protected static function booted(): void
    {
        static::creating(function (Payout $payout) {
            do {
                $ref = 'PO-'.Str::upper(Str::random(8));
            } while (static::where('reference', $ref)->exists());
            $payout->reference ??= $ref;
        });
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public function payable(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by')->withTrashed();
    }

    public function money(int $minor): string
    {
        return Format::money($minor, $this->currency);
    }

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->status] ?? $this->status);
    }

    public function overdue(): bool
    {
        return $this->status === 'pending' && $this->due_at && $this->due_at->isPast();
    }

    /** The order's reference: an exchange order's APX-… or a service order's. */
    public function orderReference(): string
    {
        return (string) ($this->payable?->reference ?? '—');
    }
}
