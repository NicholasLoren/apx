<?php

namespace App\Support\Exchange;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderRating;
use App\Models\User;
use App\Support\Identity\Levels;
use Illuminate\Support\Facades\Cache;

/**
 * A trader's record on the exchange (FR-76), shown on offers and orders.
 * Counts only orders both sides agreed: an order cancelled before agreement
 * says nothing about either side. Cached for ten minutes.
 */
class Reputation
{
    /** @return array{completed: int, rate: ?int, response_minutes: ?int, stars: ?float, ratings: int, since: ?string} */
    public static function for(User $user): array
    {
        // Plain values only: the cache will not unserialize objects (config/cache.php).
        return Cache::remember(self::key($user), 600, function () use ($user) {
            $agreed = Order::involving($user)->whereNotNull('agreed_at')
                ->whereIn('status', [OrderStatus::Completed->value, OrderStatus::Cancelled->value])
                ->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
            $completed = (int) ($agreed[OrderStatus::Completed->value] ?? 0);
            $finished = $completed + (int) ($agreed[OrderStatus::Cancelled->value] ?? 0);
            $ratings = OrderRating::where('ratee_id', $user->id);

            return [
                'completed' => $completed,
                'rate' => $finished ? (int) round($completed / $finished * 100) : null,
                'response_minutes' => self::responseMinutes($user),
                'stars' => ($count = (clone $ratings)->count()) ? round((float) $ratings->avg('stars'), 1) : null,
                'ratings' => $count,
                'since' => $user->created_at?->format('M Y'),
                'level' => Levels::label($user), // FR-113
            ];
        });
    }

    public static function forget(?User $user): void
    {
        if ($user) {
            Cache::forget(self::key($user));
        }
    }

    /**
     * Median minutes a seller took to first act on their last 50 orders: a
     * message, a counteroffer, accepting or cancelling. Null until they have one.
     */
    private static function responseMinutes(User $user): ?int
    {
        $orders = Order::where('seller_id', $user->id)->latest('id')->limit(50)
            ->with(['messages' => fn ($q) => $q->where('user_id', $user->id)->orderBy('id')->limit(1), 'proposals'])->get();

        $minutes = $orders->map(function (Order $o) use ($user) {
            $acts = collect([
                $o->messages->first()?->created_at,
                $o->proposals->firstWhere('user_id', $user->id)?->created_at,
                $o->proposals->first(fn ($p) => $p->user_id !== $user->id && $p->accepted_at)?->accepted_at,
                $o->cancelled_by === $user->id ? $o->cancelled_at : null,
            ])->filter();

            return $acts->isEmpty() ? null : max(0, (int) $o->created_at->diffInMinutes($acts->min()));
        })->filter(fn ($m) => $m !== null)->sort()->values();

        return $minutes->isEmpty() ? null : (int) $minutes->median();
    }

    private static function key(User $user): string
    {
        return "apx.reputation.{$user->id}";
    }

    /** "Usually replies within 2 hours" */
    public static function responseLabel(?int $minutes): ?string
    {
        return match (true) {
            $minutes === null => null,
            $minutes < 15 => __('Usually replies within 15 minutes'),
            $minutes < 60 => __('Usually replies within an hour'),
            $minutes < 24 * 60 => __('Usually replies within ').(int) ceil($minutes / 60).' hours',
            default => __('Usually replies within ').(int) ceil($minutes / 1440).' days',
        };
    }
}
