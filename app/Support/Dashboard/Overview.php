<?php

namespace App\Support\Dashboard;

use App\Enums\Permission;
use App\Models\AuditLog;
use App\Models\Consultation;
use App\Models\Invitation;
use App\Models\Listing;
use App\Models\RoleRequest;
use App\Models\User;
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
            $tiles[] = self::tile('consultations', 'New consultations', 'message-square', $q->count(), $q->min('created_at'),
                'reply within 1 working day', 1, route('dashboard.consultations', ['status' => 'new']));
        }
        if ($user->can(Permission::ListingsModerate->value)) {
            $q = Listing::where('status', 'pending')->where('owner_id', '!=', $user->id);
            $tiles[] = self::tile('moderation', 'Listings to review', 'shield-check', $q->count(), $q->min('submitted_at'),
                'target 24 h', 1, route('dashboard.moderation'));
        }
        if ($user->can(Permission::RoleRequestsDecide->value)) {
            $q = RoleRequest::pending()->where('user_id', '!=', $user->id);
            $tiles[] = self::tile('role-requests', 'Role requests', 'user-check', $q->count(), $q->min('created_at'),
                'target 48 h', 2, route('dashboard.role-requests'));
        }
        if ($user->can('invitations.browse')) {
            $tiles[] = self::tile('invitations', 'Pending invitations', 'mail', Invitation::pending()->count(), null,
                'links expire after 7 days', null, route('dashboard.invitations', ['status' => 'pending']));
        }

        return $tiles;
    }

    /** "12 items wait for your team; listings to review are past target." */
    public static function headline(array $tiles): string
    {
        $queues = array_filter($tiles, fn ($t) => $t['queue']);
        $total = array_sum(array_column($queues, 'count'));
        if ($total === 0) {
            return 'Nothing is waiting.';
        }

        $late = array_map(fn ($t) => mb_strtolower($t['label']), array_values(array_filter($queues, fn ($t) => $t['late'])));
        $lead = $total === 1 ? '1 item waits for your team' : "{$total} items wait for your team";

        return $lead.($late ? '; '.self::join($late).' are past target' : '').'.';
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
            $net > 0 => "so the queues grew by {$net}",
            $net < 0 => 'so the queues shrank by '.abs($net),
            default => 'so the queues held steady',
        };

        return "Today {$today['in']} arrived and {$today['out']} ".($today['out'] === 1 ? 'was' : 'were')." resolved, {$change}.";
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
