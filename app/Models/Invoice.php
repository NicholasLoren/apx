<?php

namespace App\Models;

use App\Support\Format;
use App\Support\Strings\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** An invoice for a service order; once paid it doubles as the receipt (FR-81). */
class Invoice extends Model
{
    #[Translatable]
    public const STATUSES = ['issued' => 'Waiting for payment', 'paid' => 'Paid', 'void' => 'Void'];

    #[Translatable]
    public const METHODS = ['bank-transfer' => 'Bank transfer', 'card' => 'Card', 'cash' => 'Cash at our office', 'pesapal' => 'Online, through Pesapal'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['lines' => 'array', 'seller' => 'array', 'issued_on' => 'date', 'due_on' => 'date', 'paid_on' => 'date', 'voided_at' => 'datetime', 'vat_rate' => 'float'];
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id')->withTrashed();
    }

    /** The order a commission invoice is for (FR-83). */
    public function subject(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id')->withTrashed();
    }

    /** Online payments through Pesapal (FR-80), newest first. */
    public function onlinePayments(): MorphMany
    {
        return $this->morphMany(OnlinePayment::class, 'payable')->latest('id');
    }

    public function money(int $minor): string
    {
        return Format::money($minor, $this->currency);
    }

    public function overdue(): bool
    {
        return $this->status === 'issued' && $this->due_on && $this->due_on->isBefore(today());
    }
}
