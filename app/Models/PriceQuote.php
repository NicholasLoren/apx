<?php

namespace App\Models;

use App\Support\HomeContent;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A manual quote (FR-33): replaces a mineral's shown price, in USD per `unit`,
 * until `expires_at` or until someone ends it. Needs `prices.override`; the
 * reason is for the team and the audit log, not the public site.
 */
#[Fillable(['mineral_id', 'amount', 'unit', 'basis', 'reason', 'expires_at', 'ended_at', 'created_by', 'ended_by'])]
class PriceQuote extends Model
{
    protected static function booted(): void
    {
        static::saved(fn () => HomeContent::forgetAtlas());
        static::deleted(fn () => HomeContent::forgetAtlas());
    }

    /** Quotes in force now: not ended and not expired. */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('ended_at')->where('expires_at', '>', now());
    }

    public function isActive(): bool
    {
        return $this->ended_at === null && $this->expires_at->isFuture();
    }

    public function mineral(): BelongsTo
    {
        return $this->belongsTo(Mineral::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function ender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ended_by');
    }

    protected function casts(): array
    {
        return ['amount' => 'float', 'expires_at' => 'datetime', 'ended_at' => 'datetime'];
    }
}
