<?php

namespace App\Enums;

/** FR-40: what the seller wants; a listing can have several. */
enum ListingIntent: string
{
    case Sale = 'sale';
    case Lease = 'lease';
    case JointVenture = 'joint_venture';

    public function label(): string
    {
        return match ($this) {
            self::Sale => __('For sale'),
            self::Lease => __('For lease'),
            self::JointVenture => __('Joint venture'),
        };
    }
}
