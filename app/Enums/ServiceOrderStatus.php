<?php

namespace App\Enums;

/**
 * FR-70: Draft → Submitted → In review → Active → Delivered → (In revision →
 * Delivered)… → Approved → Closed, or Cancelled before approval.
 */
enum ServiceOrderStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case InReview = 'in_review';
    case Active = 'active';
    case Delivered = 'delivered';
    case InRevision = 'in_revision';
    case Approved = 'approved';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::InReview => __('In review'),
            self::InRevision => __('In revision'),
            default => ucfirst($this->value),
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Draft => 'outline',
            self::Submitted, self::InReview => 'primary',
            self::Active, self::InRevision => 'claim',
            self::Delivered => 'ind',
            self::Approved, self::Closed => 'success',
            self::Cancelled => 'outline',
        };
    }

    public function open(): bool
    {
        return ! in_array($this, [self::Closed, self::Cancelled], true);
    }

    /** The client can still call it off without the team. */
    public function clientCancels(): bool
    {
        return in_array($this, [self::Draft, self::Submitted, self::InReview], true);
    }

    /** @return list<self> the steps shown on the order's progress line */
    public static function path(): array
    {
        return [self::Submitted, self::InReview, self::Active, self::Delivered, self::Approved, self::Closed];
    }
}
