<?php

namespace App\Enums;

/**
 * Base permissions for the staff panel. Module permissions are added in the
 * phase that introduces each module (see docs/03-development-roadmap.md).
 */
enum Permission: string
{
    case AccessAdminPanel = 'access admin panel';
    case ManageTaxonomies = 'manage taxonomies';
    case ModerateListings = 'moderate listings';
    case ReviewKyc = 'review kyc';
    case OverridePrices = 'override prices';
    case ApproveRoleRequests = 'approve role requests';
    case ManageRoles = 'manage roles';
    case ViewAuditLog = 'view audit log';

    /** Permissions granted to Staff. Admin receives every permission. */
    public static function forStaff(): array
    {
        return [
            self::AccessAdminPanel,
            self::ManageTaxonomies,
            self::ModerateListings,
            self::ReviewKyc,
            self::ApproveRoleRequests,
            self::ViewAuditLog,
        ];
    }
}
