<?php

namespace App\Enums;

/**
 * FR-50: a profile is a draft until its owner submits it; staff review it
 * before it is first public. Edits to a live profile stay live and are
 * reviewed after the fact (`changed_at`); staff can take one down.
 */
enum ProfileStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Published = 'published';
    case Rejected = 'rejected';
    case TakenDown = 'taken_down';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('In review'),
            self::Published => __('Live'),
            self::Rejected => __('Changes needed'),
            self::TakenDown => __('Taken down'),
            default => __('Draft'),
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Draft => 'outline',
            self::Pending => 'primary',
            self::Published => 'success',
            self::Rejected, self::TakenDown => 'danger',
        };
    }
}
