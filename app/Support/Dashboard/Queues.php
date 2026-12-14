<?php

namespace App\Support\Dashboard;

use App\Enums\Permission;
use App\Models\Consultation;
use App\Models\Invitation;
use App\Models\Listing;
use App\Models\RoleRequest;
use App\Models\User;

/** Counts shown in the menu and on the overview. Only what the user may see. */
class Queues
{
    /** @return array<string, int> */
    public static function counts(User $user): array
    {
        $counts = [];

        if ($user->isTeamMember() && $user->can('consultations.browse')) {
            $counts['consultations'] = Consultation::where('status', 'new')->count();
        }
        if ($user->can(Permission::ListingsModerate->value)) {
            $counts['moderation'] = Listing::where('status', 'pending')->where('owner_id', '!=', $user->id)->count();
        }
        if ($user->can(Permission::RoleRequestsDecide->value)) {
            $counts['role-requests'] = RoleRequest::pending()->where('user_id', '!=', $user->id)->count();
        }
        if ($user->can('invitations.browse')) {
            $counts['invitations'] = Invitation::pending()->count();
        }

        return array_filter($counts);
    }
}
