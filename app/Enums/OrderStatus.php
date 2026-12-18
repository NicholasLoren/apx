<?php

namespace App\Enums;

/**
 * Exchange order statuses (FR-73, docs/09-p2p-exchange.md). Step A moves an
 * agreed order straight to Awaiting delivery: payment is arranged between the
 * parties. The payment statuses are used once protected payment (FR-85) exists.
 */
enum OrderStatus: string
{
    case PendingConfirmation = 'pending_confirmation';
    case AwaitingPayment = 'awaiting_payment';
    case PaymentProcessing = 'payment_processing';
    case PaymentConfirmed = 'payment_confirmed';
    case AwaitingDelivery = 'awaiting_delivery';
    case UnderInspection = 'under_inspection';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Disputed = 'disputed';
    case Refunded = 'refunded';

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }

    public function badge(): string
    {
        return match ($this) {
            self::PendingConfirmation => 'primary',
            self::Completed => 'success',
            self::Cancelled, self::Refunded => 'outline',
            self::Disputed => 'danger',
            default => 'claim',
        };
    }

    /** Still moving: neither finished nor cancelled. */
    public function open(): bool
    {
        return ! in_array($this, [self::Completed, self::Cancelled, self::Refunded], true);
    }

    /** The steps shown on the order page, in order. @return list<self> */
    public static function path(): array
    {
        return [self::PendingConfirmation, self::AwaitingDelivery, self::UnderInspection, self::Completed];
    }
}
