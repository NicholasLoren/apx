<?php

namespace App\Enums;

/**
 * Roles from FRD §2. A user may hold several roles; authorization checks
 * permissions, not role names, wherever a permission exists.
 */
enum Role: string
{
    case Client = 'client';
    case Professional = 'professional';
    case Company = 'company';
    case Lister = 'lister';
    case Staff = 'staff';
    case Admin = 'admin';

    /** Roles a signed-in user may request (FR-111). Staff approve. */
    public static function requestable(): array
    {
        return [self::Professional, self::Company, self::Lister];
    }

    /** Roles that may open the Filament staff panel. */
    public static function staff(): array
    {
        return [self::Staff, self::Admin];
    }

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
