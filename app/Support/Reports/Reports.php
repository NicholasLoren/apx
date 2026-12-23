<?php

namespace App\Support\Reports;

use App\Enums\ServiceOrderStatus;
use App\Models\Consultation;
use App\Models\Invoice;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Payout;
use App\Models\Profile;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Support\Format;
use App\Support\Strings\Translatable;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Reports (FR-124): counts by period, straight from the records, so each
 * figure can be traced to the rows behind it. Money figures, by currency, are
 * only built for people with `finance.view`, including commission charged
 * (FR-83) and payouts sent (FR-84).
 */
class Reports
{
    #[Translatable]
    public const GRAINS = ['month' => 'By month', 'quarter' => 'By quarter', 'year' => 'By year'];

    #[Translatable]
    public const COUNTS = [
        'users' => 'People who signed up',
        'verified' => 'Identities verified',
        'listings' => 'Listings published',
        'experts' => 'Expert and company profiles published',
        'bookings' => 'Consultations booked',
        'exchange' => 'Exchange orders completed',
        'services' => 'Service orders approved',
        // FR-125: the exchange.
        'orders_started' => 'Exchange orders started',
        'buyers' => 'Buyers with an agreed order',
        'sellers' => 'Sellers with an agreed order',
    ];

    #[Translatable]
    public const MONEY = [
        'exchange_value' => 'Value of completed exchange orders',
        'service_fees' => 'Fees on approved service orders',
        'invoices_paid' => 'Invoices paid',
        'commission' => 'Commission charged',
        'payouts' => 'Payouts sent',
    ];

    /**
     * @return array{periods: list<string>, rows: array<string, array{label: string, values: list<int|string>, total: int|string}>, live: array<string, int>}
     */
    public function build(string $grain, CarbonImmutable $from, CarbonImmutable $to, bool $money): array
    {
        $grain = array_key_exists($grain, self::GRAINS) ? $grain : 'month';
        $periods = $this->periods($grain, $from, $to);
        $end = $to->endOfDay();
        $bucket = fn ($at) => $at ? $this->label($grain, CarbonImmutable::parse($at)) : null;
        $count = function (Collection $stamps) use ($periods, $bucket) {
            $by = $stamps->map($bucket)->filter()->countBy();
            $values = array_map(fn ($p) => (int) ($by[$p] ?? 0), $periods);

            return ['values' => $values, 'total' => array_sum($values)];
        };
        $between = fn ($q, string $col) => $q->whereBetween($col, [$from->startOfDay(), $end]);

        $rows = [];
        $sources = [
            'users' => fn () => $between(User::query(), 'created_at')->pluck('created_at'),
            'verified' => fn () => $between(User::query(), 'identity_verified_at')->pluck('identity_verified_at'),
            'listings' => fn () => $between(Listing::withTrashed(), 'published_at')->pluck('published_at'),
            'experts' => fn () => $between(Profile::withTrashed(), 'published_at')->pluck('published_at'),
            'bookings' => fn () => $between(Consultation::withTrashed(), 'created_at')->pluck('created_at'),
            'exchange' => fn () => $between(Order::query(), 'completed_at')->pluck('completed_at'),
            'services' => fn () => $between(ServiceOrder::withTrashed(), 'approved_at')->pluck('approved_at'),
        ];
        foreach ($sources as $key => $source) {
            $rows[$key] = ['label' => __(self::COUNTS[$key])] + $count($source());
        }
        // FR-125: orders started, and distinct buyers and sellers who agreed an order, per period.
        $rows['orders_started'] = ['label' => __(self::COUNTS['orders_started'])] + $count($between(Order::query(), 'created_at')->pluck('created_at'));
        $agreed = $between(Order::query(), 'agreed_at')->get(['agreed_at', 'buyer_id', 'seller_id']);
        foreach (['buyers' => 'buyer_id', 'sellers' => 'seller_id'] as $key => $col) {
            $by = $agreed->groupBy(fn ($o) => $bucket($o->agreed_at))->map(fn ($g) => $g->pluck($col)->unique()->count());
            $values = array_map(fn ($p) => (int) ($by[$p] ?? 0), $periods);
            $rows[$key] = ['label' => __(self::COUNTS[$key]), 'values' => $values, 'total' => $agreed->pluck($col)->unique()->count()];
        }

        if ($money) {
            $sum = function (Collection $records, string $atCol, string $amountCol, string $label) use ($periods, $bucket, &$rows) {
                foreach ($records->groupBy('currency') as $currency => $group) {
                    $by = [];
                    foreach ($group as $r) {
                        $p = $bucket($r->{$atCol});
                        $by[$p] = ($by[$p] ?? 0) + (int) $r->{$amountCol};
                    }
                    $values = array_map(fn ($p) => Format::money((int) ($by[$p] ?? 0), $currency), $periods);
                    $rows[$label.'_'.$currency] = ['label' => __(self::MONEY[$label]).' ('.$currency.')', 'values' => $values, 'total' => Format::money((int) array_sum($by), $currency), 'money' => true];
                }
            };
            $sum($between(Order::query(), 'completed_at')->whereNotNull('total_minor')->get(['completed_at', 'total_minor', 'currency']), 'completed_at', 'total_minor', 'exchange_value');
            // FR-125: completed value by kind of offer (ore, tailings, equipment and any added types).
            $completed = $between(Order::query(), 'completed_at')->whereNotNull('total_minor')->with('listing:id,listing_type_id', 'listing.type:id,name')->get(['id', 'listing_id', 'completed_at', 'total_minor', 'currency']);
            foreach ($completed->groupBy(fn ($o) => $o->listing?->type?->name ?? 'Other') as $type => $group) {
                foreach ($group->groupBy('currency') as $currency => $g) {
                    $by = [];
                    foreach ($g as $o) {
                        $p = $bucket($o->completed_at);
                        $by[$p] = ($by[$p] ?? 0) + (int) $o->total_minor;
                    }
                    $rows['exchange_type_'.$type.'_'.$currency] = ['label' => __('Completed ').mb_strtolower($type).__(' orders (').$currency.')', 'values' => array_map(fn ($p) => Format::money((int) ($by[$p] ?? 0), $currency), $periods),
                        'total' => Format::money((int) array_sum($by), $currency), 'money' => true];
                }
            }
            $sum($between(ServiceOrder::withTrashed(), 'approved_at')->whereNotNull('price_minor')->whereIn('status', [ServiceOrderStatus::Approved->value, ServiceOrderStatus::Closed->value])->get(['approved_at', 'price_minor', 'currency']), 'approved_at', 'price_minor', 'service_fees');
            $sum($between(Invoice::query(), 'paid_on')->where('status', 'paid')->get(['paid_on', 'total_minor', 'currency']), 'paid_on', 'total_minor', 'invoices_paid');
            // FR-83: commission by the day it was charged, less any reversed; FR-84: payouts by the day they were sent.
            $charged = collect([Order::class, ServiceOrder::class])->flatMap(fn ($class) => $between($class::withTrashed(), 'commission_charged_at')
                ->whereNotNull('commission_minor')->get(['commission_charged_at', 'commission_minor', 'currency', 'commission'])
                ->reject(fn ($o) => isset($o->commission['reversed'])));
            $sum($charged, 'commission_charged_at', 'commission_minor', 'commission');
            $sum($between(Payout::query(), 'sent_at')->where('status', 'sent')->get(['sent_at', 'amount_minor', 'currency']), 'sent_at', 'amount_minor', 'payouts');
        }

        return [
            'periods' => $periods,
            'rows' => $rows,
            'live' => [
                'Listings live now' => Listing::published()->count(),
                'Profiles live now' => Profile::published()->count(),
                'People with an account' => User::count(),
                'Verified identities' => User::whereNotNull('identity_verified_at')->count(),
                'Live exchange offers' => Listing::published()->whereHas('type', fn ($q) => $q->whereIn('slug', Listing::ORDERABLE))->count(),
                'Open exchange orders' => Order::whereNotIn('status', ['completed', 'cancelled', 'refunded'])->count(),
            ],
        ];
    }

    /** @return list<list<string>> rows for a spreadsheet, headings first */
    public function table(array $report): array
    {
        $out = [array_merge([__('Figure')], $report['periods'], [__('Total')])];
        foreach ($report['rows'] as $row) {
            $out[] = array_merge([$row['label']], array_map('strval', $row['values']), [(string) $row['total']]);
        }

        return $out;
    }

    /** @return list<string> */
    private function periods(string $grain, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $out = [];
        $cursor = match ($grain) {
            'year' => $from->startOfYear(), 'quarter' => $from->startOfQuarter(), default => $from->startOfMonth()
        };
        while ($cursor->lte($to) && count($out) < 120) {
            $out[] = $this->label($grain, $cursor);
            $cursor = match ($grain) {
                'year' => $cursor->addYear(), 'quarter' => $cursor->addQuarter(), default => $cursor->addMonth()
            };
        }

        return $out;
    }

    private function label(string $grain, CarbonImmutable $at): string
    {
        $at = $at->setTimezone(setting('formats.timezone'));

        return match ($grain) {
            'year' => $at->format('Y'), 'quarter' => $at->format('Y').' Q'.$at->quarter, default => $at->format('M Y')
        };
    }
}
