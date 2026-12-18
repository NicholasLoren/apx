<?php

namespace App\Support\Dashboard;

use App\Enums\Permission;
use App\Enums\Scope;
use App\Models\Consultation;
use App\Models\Invitation;
use App\Models\KycCheck;
use App\Models\Listing;
use App\Models\Order;
use App\Models\OrderMessage;
use App\Models\Profile;
use App\Models\ProviderService;
use App\Models\RoleRequest;
use App\Models\ServiceOrder;
use App\Models\User;

/** Counts shown in the menu and on the overview. Only what the user may see. */
class Queues
{
    /** @return array<string, int> */
    public static function counts(User $user): array
    {
        $counts = [];

        // Orders: the user's orders with messages they have not seen; for those who settle disputes, open disputes too.
        if ($user->grant('orders.browse') !== null) {
            $counts['orders'] = Order::involving($user)->whereExists(fn ($q) => $q->selectRaw('1')->from((new OrderMessage)->getTable().' as m')
                ->whereColumn('m.order_id', 'orders.id')
                ->where(fn ($q) => $q->whereNull('m.user_id')->orWhere('m.user_id', '!=', $user->id))
                ->whereRaw('m.created_at > coalesce(case when orders.buyer_id = ? then orders.buyer_read_at else orders.seller_read_at end, ?)', [$user->id, '1970-01-01 00:00:01'])
            )->count();
            if ($user->can(Permission::OrdersResolve->value)) {
                $counts['orders'] += Order::where('status', 'disputed')->count();
            }
        }
        // Service orders waiting for this user: a delivery to review, or work to accept or deliver; the team also sees unassigned ones.
        if ($user->grant('service-orders.browse') !== null) {
            $counts['service-orders'] = ServiceOrder::where(fn ($q) => $q
                ->where(fn ($q) => $q->where('client_id', $user->id)->where('status', 'delivered'))
                ->orWhere(fn ($q) => $q->where('assignee_id', $user->id)->whereIn('status', ['submitted', 'in_review', 'in_revision'])))->count();
            if ($user->grant('service-orders.update') === Scope::All) {
                $counts['service-orders'] += ServiceOrder::whereNull('assignee_id')->whereIn('status', ['submitted', 'in_review'])->count();
            }
        }
        if ($user->can(Permission::KycDecide->value)) {
            $counts['kyc'] = KycCheck::where('status', 'pending')->where('user_id', '!=', $user->id)->count();
        }
        if ($user->isTeamMember() && $user->can('consultations.browse')) {
            $counts['consultations'] = Consultation::where('status', 'new')->count();
        }
        if ($user->can(Permission::ListingsModerate->value)) {
            $counts['moderation'] = Listing::where('status', 'pending')->where('owner_id', '!=', $user->id)->count();
        }
        if ($user->can(Permission::ProfilesModerate->value)) {
            $counts['profile-review'] = ProviderService::where('status', 'pending')->whereHas('profile', fn ($q) => $q->where('user_id', '!=', $user->id))->count()
                + Profile::where('user_id', '!=', $user->id)->where(fn ($q) => $q->where('status', 'pending')->orWhere(fn ($q) => $q->where('status', 'published')->whereNotNull('changed_at')))->count();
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
