<?php

namespace App\Enums;

/**
 * Special permissions (D-09): actions that are not plain resource abilities.
 * Resource abilities (`listings.update`, `users.browse.own` …) come from
 * Resource and Ability; `App\Support\Access\Catalogue` lists every name.
 */
enum Permission: string
{
    case TeamMember = 'team.member';
    case ListingsModerate = 'listings.moderate';
    case KycDecide = 'kyc.decide';
    case PricesOverride = 'prices.override';
    case UsersInvite = 'users.invite';
    case UsersInviteAdmin = 'users.inviteAdmin';
    case UsersImpersonate = 'users.impersonate';
    case UsersSuspend = 'users.suspend';
    case RoleRequestsDecide = 'roleRequests.decide';
    case SystemQueues = 'system.queues';

    public function label(): string
    {
        return match ($this) {
            self::TeamMember => 'Team member: sees the team\'s work, signs in with a password only',
            self::ListingsModerate => 'Approve or reject listings',
            self::KycDecide => 'Approve or reject KYC checks',
            self::PricesOverride => 'Override imported prices',
            self::UsersInvite => 'Invite people',
            self::UsersInviteAdmin => 'Invite admins and super admins',
            self::UsersImpersonate => 'Sign in as another user',
            self::UsersSuspend => 'Suspend and reactivate accounts',
            self::RoleRequestsDecide => 'Approve or reject role requests',
            self::SystemQueues => 'Open the queue monitor (Horizon)',
        };
    }
}
