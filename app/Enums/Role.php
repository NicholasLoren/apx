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

    /** Staff roles: they see the team's queues in the dashboard (D-11). */
    public static function staff(): array
    {
        return [self::Staff, self::Admin];
    }

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
