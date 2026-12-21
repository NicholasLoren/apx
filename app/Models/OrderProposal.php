<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One side's proposed terms for an order (FR-73). Each change is a new row; the order keeps every version. */
class OrderProposal extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['quantity' => 'float', 'accepted_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function totalMinor(): int
    {
        return (int) round($this->quantity * $this->price_minor);
    }

    /** "20 t at $2,850 /t, total $57,000" */
    public function summary(Order $order): string
    {
        return $order->quantityLabel($this->quantity).' at '.$order->money($this->price_minor).' /'.$order->unit
            .__(', total ').$order->money($this->totalMinor());
    }
}
