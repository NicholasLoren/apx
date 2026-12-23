<?php

namespace App\Support\Finance;

use App\Models\CommissionRate;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\ServiceOrder;
use App\Support\Auditor;
use App\Support\Format;
use App\Support\Strings\Translatable;

/**
 * Commission (FR-83, D-26). Settings → Commission holds a rate per kind of trade, inside
 * a range, with overrides for one provider or one service category (provider first,
 * then category, then the default). An order keeps the rule it was agreed under, in its
 * `commission` column, so later changes never touch it.
 *
 * Who pays: the seller (taken from what they receive), the buyer (added to what they
 * pay) or half each. When: once payment is confirmed, or once the order is complete.
 * How: kept back from the payment when APXTRACT holds it (FR-85); otherwise, and when
 * Settings say so, invoiced to whoever pays it. Never on mines or claims (FR-82), and
 * never on APXTRACT's own services.
 */
class Commission
{
    #[Translatable]
    public const TRADES = ['services' => 'Services by experts and companies', 'ore' => 'Ore and minerals', 'tailings' => 'Tailings', 'equipment' => 'Equipment'];

    public function __construct(private Auditor $auditor) {}

    /** The kind of trade an exchange order is, or null when commission never applies (mines, claims). */
    public static function tradeOf(Order|ServiceOrder $order): ?string
    {
        if ($order instanceof ServiceOrder) {
            return $order->profile_id ? 'services' : null; // our own services carry none
        }
        $slug = $order->listing?->type?->slug;

        return in_array($slug, ['ore', 'tailings', 'equipment'], true) ? $slug : null;
    }

    /**
     * The rule in force now, or null when commission is off, not started, or does not apply.
     *
     * @return array{trade: string, rate: float, source: string, bearer: string, due: string, collection: string, refund: string}|null
     */
    public function rule(string $trade, ?int $providerId = null, ?string $category = null): ?array
    {
        if (! setting('commission.enabled')) {
            return null;
        }
        $starts = setting('commission.starts_on');
        if (filled($starts) && now((string) setting('formats.timezone', config('app.timezone')))->toDateString() < $starts) {
            return null;
        }
        $rate = (float) setting('commission.rate_'.$trade);
        $source = 'default';
        if ($trade === 'services') {
            $override = ($providerId ? CommissionRate::where('provider_id', $providerId)->whereNull('category')->first() : null)
                ?? ($category ? CommissionRate::whereNull('provider_id')->where('category', $category)->first() : null);
            if ($override) {
                [$rate, $source] = [$override->rate, $override->provider_id ? 'provider' : 'category'];
            }
        }
        $rate = max((float) setting('commission.min_rate'), min((float) setting('commission.max_rate'), $rate));

        return ['trade' => $trade, 'rate' => round($rate, 2), 'source' => $source, 'bearer' => (string) setting('commission.bearer'),
            'due' => (string) setting('commission.due'), 'collection' => (string) setting('commission.collection'), 'refund' => (string) setting('commission.refund')];
    }

    /** @return array{0: int, 1: int, 2: int} [commission, the buyer's part, the seller's part] in minor units */
    public static function amounts(array $rule, int $amount): array
    {
        $commission = (int) round($amount * $rule['rate'] / 100);
        $half = intdiv($commission, 2);

        return match ($rule['bearer']) {
            'buyer' => [$commission, $commission, 0],
            'split' => [$commission, $commission - $half, $half],
            default => [$commission, 0, $commission],
        };
    }

    /** What the buyer's part would be on this amount under the rule in force now (for the preview before agreeing). */
    public function preview(Order|ServiceOrder $order, int $amount): ?array
    {
        $trade = self::tradeOf($order);
        $rule = $trade ? $this->rule($trade, ...$this->who($order)) : null;
        if (! $rule) {
            return null;
        }
        [$c, $b, $s] = self::amounts($rule, $amount);

        return $rule + ['minor' => $c, 'buyer_minor' => $b, 'seller_minor' => $s, 'base_minor' => $amount];
    }

    /** Fix on the order the rule it is agreed under, and the amounts. Called when terms or a price are agreed. */
    public function fix(Order|ServiceOrder $order, ?int $amount): void
    {
        $snapshot = $amount ? $this->preview($order, $amount) : null;
        $order->forceFill(['commission' => $snapshot, 'commission_minor' => $snapshot['minor'] ?? null])->save();
        if ($snapshot && $snapshot['minor'] > 0) {
            $this->auditor->record('commission.fixed', $order, ['reference' => $order->reference, 'rate' => $snapshot['rate'], 'source' => $snapshot['source'],
                'bearer' => $snapshot['bearer'], 'minor' => $snapshot['minor'], 'currency' => $order->currency], system: true);
        }
    }

    /** The buyer's part of the commission on this order, in minor units. */
    public static function buyerPart(Order|ServiceOrder $order): int
    {
        return (int) ($order->commission['buyer_minor'] ?? 0);
    }

    public static function sellerPart(Order|ServiceOrder $order): int
    {
        return (int) ($order->commission['seller_minor'] ?? 0);
    }

    /**
     * An event on the order: 'paid' (payment confirmed) or 'completed'. Charges the
     * commission once, when the rule says it is due (and at completion at the latest):
     * parts APXTRACT holds are kept back, the rest is invoiced.
     */
    public function due(Order|ServiceOrder $order, string $event): void
    {
        $rule = $order->commission;
        if (! $rule || ($rule['minor'] ?? 0) <= 0 || $order->commission_charged_at || ($event !== $rule['due'] && $event !== 'completed')) {
            return;
        }
        $held = $rule['collection'] === 'deduct' ? Payouts::received($order) : 0;
        $invoices = [];
        foreach (['buyer' => $rule['buyer_minor'], 'seller' => $rule['seller_minor']] as $side => $part) {
            if ($part <= 0) {
                continue;
            }
            // Held money covers the buyer's part only if they paid it on top; the seller's part is kept from their payout.
            $kept = $held > 0 && ($side === 'seller' || $held >= $rule['base_minor'] + $rule['buyer_minor']);
            $invoices[$side] = $kept ? 'kept' : $this->invoice($order, $side, $part);
        }
        $order->forceFill(['commission_charged_at' => now(), 'commission' => $rule + ['charged' => $invoices]])->save();
        $this->auditor->record('commission.charged', $order, ['reference' => $order->reference, 'minor' => $rule['minor'], 'currency' => $order->currency, 'how' => $invoices], system: true);
    }

    /** The order was refunded or cancelled after commission was charged: undo it if Settings said so when it was agreed. */
    public function reverse(Order|ServiceOrder $order, string $why): void
    {
        $rule = $order->commission;
        if (! $rule || ! $order->commission_charged_at || $rule['refund'] !== 'refund' || isset($rule['reversed'])) {
            return;
        }
        $voided = Invoice::where('kind', 'commission')->whereMorphedTo('subject', $order)->where('status', 'issued')->get();
        foreach ($voided as $invoice) {
            $invoice->update(['status' => 'void', 'voided_at' => now(), 'void_reason' => __('The order was :why, so its commission is refunded.', ['why' => $why])]);
            $this->auditor->record('invoice.voided', $invoice, ['number' => $invoice->number, 'reason' => 'order '.$why, 'was_paid' => false], system: true);
        }
        $order->forceFill(['commission' => $rule + ['reversed' => now()->toIso8601String()]])->save();
        $this->auditor->record('commission.reversed', $order, ['reference' => $order->reference, 'why' => $why, 'voided' => $voided->pluck('number')->all()], system: true);
    }

    /** "5% (paid by the seller)", for order pages. */
    public static function describe(array $rule): string
    {
        $rate = rtrim(rtrim(number_format($rule['rate'], 2, '.', ''), '0'), '.');

        return __(':rate% commission, paid by :who', ['rate' => $rate, 'who' => match ($rule['bearer']) {
            'buyer' => __('the buyer'), 'split' => __('the buyer and the seller, half each'), default => __('the seller'),
        }]);
    }

    /** @return array{0: ?int, 1: ?string} provider, category */
    private function who(Order|ServiceOrder $order): array
    {
        if ($order instanceof Order) {
            return [$order->seller_id, null];
        }

        return [$order->profile?->user_id ?? $order->assignee_id, $order->providerService?->service?->category];
    }

    /** Invoice a part of the commission to the side that pays it; returns the number, or null if invoices cannot be issued. */
    private function invoice(Order|ServiceOrder $order, string $side, int $part): ?string
    {
        $payer = $order instanceof Order
            ? ($side === 'buyer' ? $order->buyer : $order->seller)
            : ($side === 'buyer' ? $order->client : ($order->profile?->owner ?? $order->assignee));
        $rule = $order->commission;
        $line = __('Commission on order :reference (:rate% of :amount)', ['reference' => $order->reference, 'rate' => $rule['rate'],
            'amount' => Format::money((int) $rule['base_minor'], (string) $order->currency)]);
        $invoice = $payer ? app(Invoices::class)->issueCommission($payer, $order, $part, $line) : null;

        return $invoice?->number;
    }
}
