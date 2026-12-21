<?php

namespace App\Enums;

/** FR-112: Pending, Verified, Rejected, More information needed; Expired once the identity document runs out. */
enum KycStatus: string
{
    case Pending = 'pending';
    case Verified = 'verified';
    case Rejected = 'rejected';
    case MoreInfo = 'more_info';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Being checked'),
            self::MoreInfo => __('More information needed'),
            default => ucfirst($this->value),
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'primary',
            self::Verified => 'success',
            self::Rejected => 'danger',
            self::MoreInfo => 'claim',
            self::Expired => 'outline',
        };
    }
}
