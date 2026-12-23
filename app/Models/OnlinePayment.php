<?php

namespace App\Models;

use App\Support\Format;
use App\Support\Strings\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** A payment made, or tried, online through Pesapal (FR-80, D-35). */
class OnlinePayment extends Model
{
    #[Translatable]
    public const STATUSES = ['pending' => 'Not paid yet', 'completed' => 'Paid', 'failed' => 'Failed', 'reversed' => 'Reversed'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['completed_at' => 'datetime', 'applied_at' => 'datetime', 'checked_at' => 'datetime', 'refund_requested_at' => 'datetime'];
    }

    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function money(?int $minor = null): string
    {
        return Format::money($minor ?? $this->amount_minor, $this->currency);
    }

    /** Paid, but not applied to anything (a second payment, a voided invoice, a different amount): money to give back or match by hand. */
    public function unapplied(): bool
    {
        return $this->status === 'completed' && $this->applied_at === null;
    }

    public function refundable(): bool
    {
        return $this->status === 'completed' && $this->refund_requested_at === null && filled($this->confirmation_code);
    }
}
