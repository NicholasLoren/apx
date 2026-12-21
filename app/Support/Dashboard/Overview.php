<?php

namespace App\Support\Dashboard;

use App\Enums\Permission;
use App\Enums\Scope;
use App\Models\AuditLog;
use App\Models\Consultation;
use App\Models\Invitation;
use App\Models\KycCheck;
use App\Models\Listing;
use App\Models\Profile;
use App\Models\ProviderService;
use App\Models\RoleRequest;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Support\Finance\Reconciliation;
use App\Support\HomeContent;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * What the dashboard overview shows a team member (D-11): one tile per queue
 * they may act on, with the oldest waiting item against its target, and how
 * much work arrived and was resolved on each of the last 14 days.
 */
class Overview
{
    public const DAYS = 14;

    /**
     * @return list<array{key: string, label: string, icon: string, count: int, oldest: ?Carbon, target: string, late: bool, url: string, queue: bool}>
     */
    public static function tiles(User $user): array
    {
        $tiles = [];

        if ($user->isTeamMember() && $user->can('consultations.browse')) {
            $q = Consultation::where('status', 'new');
            $tiles[] = self::tile('consultations', __('New consultations'), 'message-square', $q->count(), $q->min('created_at'),
                __('reply within 1 working day'), 1, route('dashboard.consultations', ['status' => 'new']));
        }
        if ($user->can(Permission::ListingsModerate->value)) {
            $q = Listing::where('status', 'pending')->where('owner_id', '!=', $user->id);
            $tiles[] = self::tile('moderation', __('Listings to review'), 'shield-check', $q->count(), $q->min('submitted_at'),
                __('target 24 h'), 1, route('dashboard.moderation'));
        }
        if ($user->can(Permission::RoleRequestsDecide->value)) {
            $q = RoleRequest::pending()->where('user_id', '!=', $user->id);
            $tiles[] = self::tile('role-requests', __('Role requests'), 'user-check', $q->count(), $q->min('created_at'),
                __('target 48 h'), 2, route('dashboard.role-requests'));
        }
        // FR-121: the other queues, each linking to where it is worked.
        if ($user->can(Permission::KycDecide->value)) {
            $q = KycCheck::where('status', 'pending')->where('user_id', '!=', $user->id);
            $tiles[] = self::tile('kyc', __('Identity checks'), 'id-card', $q->count(), $q->min('submitted_at'), __('target 1 working day'), 1, route('dashboard.kyc'));
        }
        if ($user->can(Permission::ProfilesModerate->value)) {
            $q = Profile::where('user_id', '!=', $user->id)->where('status', 'pending');
            $services = ProviderService::where('status', 'pending')->whereHas('profile', fn ($p) => $p->where('user_id', '!=', $user->id));
            $tiles[] = self::tile('profile-review', __('Profiles and services to review'), 'badge-check', $q->count() + $services->count(),
                collect([$q->min('submitted_at'), $services->min('submitted_at')])->filter()->min(), __('target 48 h'), 2, route('dashboard.profile-review'));
        }
        if ($user->grant('service-orders.update') === Scope::All) {
            $q = ServiceOrder::whereNull('assignee_id')->whereIn('status', ['submitted', 'in_review']);
            $tiles[] = self::tile('service-orders', __('Service orders to assign'), 'briefcase-business', $q->count(), $q->min('submitted_at'), __('target 1 working day'), 1, route('dashboard.service-orders', ['show' => 'unassigned']));
        }
        if ($user->can(Permission::FinanceView->value)) {
            $rows = app(Reconciliation::class)->differences();
            $payments = $rows->whereIn('issue', ['payment_unconfirmed', 'payment_not_received', 'payment_amount']);
            $tiles[] = self::tile('reconciliation', __('Payments to check'), 'scale', $payments->count(), $payments->min('since'), __('not confirmed, not received or not matching'), 3, route('dashboard.reconciliation'));
        }
        if ($user->can('prices.update')) {
            $stale = collect(HomeContent::ticker())->where('priceStale', true);
            $tiles[] = self::tile('prices', __('Prices out of date'), 'trending-up', $stale->count(), null, __('no automatic feed yet: update by hand'), null, route('dashboard.prices'));
        }
        if ($user->can('invitations.browse')) {
            $tiles[] = self::tile('invitations', __('Pending invitations'), 'mail', Invitation::pending()->count(), null,
                __('links expire after 7 days'), null, route('dashboard.invitations', ['status' => 'pending']));
        }

        return $tiles;
    }

    /** "12 items wait for your team; listings to review are past target." */
    public static function headline(array $tiles): string
    {
        $queues = array_filter($tiles, fn ($t) => $t['queue']);
        $total = array_sum(array_column($queues, 'count'));
        if ($total === 0) {
            return __('Nothing is waiting.');
        }

        $late = array_map(fn ($t) => mb_strtolower($t['label']), array_values(array_filter($queues, fn ($t) => $t['late'])));
        $lead = $total === 1 ? __('1 item waits for your team') : __(':total items wait for your team', ['total' => $total]);

        return $lead.($late ? '; '.self::join($late).__(' are past target') : '').'.';
    }

    /**
     * Items that arrived in, and left, the queues this user works, per day.
     *
     * @return list<array{date: CarbonImmutable, in: int, out: int}>
     */
    public static function flow(User $user): array
    {
        $start = CarbonImmutable::now(setting('formats.timezone'))->startOfDay()->subDays(self::DAYS - 1);
        $from = $start->utc();
        $in = collect();
        $out = collect();

        if ($user->isTeamMember() && $user->can('consultations.browse')) {
            $in->push(...Consultation::withTrashed()->where('created_at', '>=', $from)->pluck('created_at'));
            $out->push(...AuditLog::where('action', 'consultation.updated')->where('created_at', '>=', $from)
                ->where('meta->from->status', 'new')->pluck('created_at'));
        }
        if ($user->can(Permission::ListingsModerate->value)) {
            $in->push(...AuditLog::where('action', 'listing.submitted')->where('created_at', '>=', $from)->pluck('created_at'));
            $out->push(...AuditLog::whereIn('action', ['listing.approved', 'listing.rejected'])->where('created_at', '>=', $from)->pluck('created_at'));
        }
        if ($user->can(Permission::RoleRequestsDecide->value)) {
            $in->push(...RoleRequest::where('created_at', '>=', $from)->pluck('created_at'));
            $out->push(...RoleRequest::where('decided_at', '>=', $from)->pluck('decided_at'));
        }

        $byDay = fn (Collection $times) => $times->countBy(fn ($t) => Carbon::parse($t)->timezone(setting('formats.timezone'))->toDateString());
        [$in, $out] = [$byDay($in), $byDay($out)];

        return array_map(function ($i) use ($start, $in, $out) {
            $day = $start->addDays($i);

            return ['date' => $day, 'in' => $in[$day->toDateString()] ?? 0, 'out' => $out[$day->toDateString()] ?? 0];
        }, range(0, self::DAYS - 1));
    }

    /** One sentence that says what today's bars mean. */
    public static function flowSummary(array $flow): string
    {
        $today = end($flow);
        $net = $today['in'] - $today['out'];
        $change = match (true) {
            $net > 0 => __('so the queues grew by :net', ['net' => $net]),
            $net < 0 => __('so the queues shrank by ').abs($net),
            default => __('so the queues held steady'),
        };

        return __('Today :in arrived and :out ', ['in' => $today['in'], 'out' => $today['out']]).($today['out'] === 1 ? 'was' : 'were').__(' resolved, :change.', ['change' => $change]);
    }

    private static function tile(string $key, string $label, string $icon, int $count, mixed $oldest, string $target, ?int $days, string $url): array
    {
        $oldest = $count && $oldest ? Carbon::parse($oldest) : null;

        return [
            'key' => $key, 'label' => $label, 'icon' => $icon, 'count' => $count, 'oldest' => $oldest,
            'target' => $target, 'late' => $days !== null && $oldest?->lt(now()->subDays($days)) === true,
            'url' => $url, 'queue' => $days !== null,
        ];
    }

    private static function join(array $parts): string
    {
        return count($parts) < 2 ? ($parts[0] ?? '') : implode(', ', array_slice($parts, 0, -1)).' and '.end($parts);
    }
}
