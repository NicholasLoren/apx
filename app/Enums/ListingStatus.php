<?php

namespace App\Enums;

/** FR-41, FR-43: draft → pending → approved or rejected; approved can be taken down. */
enum ListingStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case TakenDown = 'taken_down';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('In review'),
            self::Approved => __('Live'),
            self::TakenDown => __('Taken down'),
            default => ucfirst($this->value),
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Draft => 'outline',
            self::Pending => 'primary',
            self::Approved => 'success',
            self::Rejected, self::TakenDown => 'danger',
        };
    }

    /** The owner may edit it (FR-41: drafts and rejected items). */
    public function editable(): bool
    {
        return in_array($this, [self::Draft, self::Rejected], true);
    }
}
