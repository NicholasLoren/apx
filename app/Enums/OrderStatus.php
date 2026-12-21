<?php

namespace App\Enums;

/**
 * Exchange order statuses (FR-73, docs/09-p2p-exchange.md). Once terms are
 * agreed the buyer pays the seller by bank or card and records it (Awaiting
 * payment → Payment sent); the seller confirms the money arrived (→ Awaiting
 * delivery). Payment confirmed is kept for a payment partner (FR-85), which
 * will confirm payments itself.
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
        return match ($this) {
            self::PaymentProcessing => __('Payment sent'),
            default => ucfirst(str_replace('_', ' ', $this->value)),
        };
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
        return [self::PendingConfirmation, self::AwaitingPayment, self::PaymentProcessing, self::AwaitingDelivery, self::UnderInspection, self::Completed];
    }
}
