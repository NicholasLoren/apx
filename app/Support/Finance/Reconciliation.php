<?php

namespace App\Support\Finance;

use App\Enums\OrderStatus;
use App\Enums\Permission;
use App\Models\Invoice;
use App\Models\OnlinePayment;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\Reconciliation as Resolved;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Support\Auditor;
use App\Support\Format;
use App\Support\Strings\Translatable;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Reconciliation (FR-84). Lists the money records that do not add up or need
 * someone to act, until finance resolves each with a note. With no payment
 * partner for exchange orders yet the records are the payments people report
 * on exchange orders, our invoices, refunds decided in disputes, and Pesapal
 * payments of invoices that could not be applied or were reversed (FR-80).
 * Also payouts not sent in time, money held for orders that were refunded or
 * cancelled, and commission that could not be invoiced (FR-83, FR-85).
 */
class Reconciliation
{
    #[Translatable]
    public const ISSUES = [
        'payment_unconfirmed' => 'Payment reported, not confirmed by the seller',
        'payment_not_received' => 'Seller says the money did not arrive',
        'payment_amount' => 'Confirmed payments differ from the order total',
        'invoice_overdue' => 'Invoice overdue',
        'refund_due' => 'Refund decided in a dispute',
        'online_unapplied' => 'Paid online, not applied to the invoice',
        'online_reversed' => 'Online payment reversed after the invoice was paid',
        'payout_overdue' => 'Payout not sent by its date',
        'held_refund' => 'Money held for a refunded or cancelled order',
        'commission_uninvoiced' => 'Commission due but not invoiced',
    ];

    /** Days a reported payment may wait for the seller before it is listed. */
    public const CONFIRM_DAYS = 7;

    public function __construct(private Auditor $auditor) {}

    /** @return Collection<int, array{issue: string, label: string, subject: Model, ref: string, who: string, amount: ?string, since: CarbonInterface, url: string}> */
    public function differences(): Collection
    {
        $rows = collect();
        $resolved = Resolved::get(['subject_type', 'subject_id', 'issue'])->map(fn ($r) => $r->subject_type.'#'.$r->subject_id.'#'.$r->issue)->flip();
        $add = function (string $issue, Model $subject, string $ref, string $who, ?string $amount, $since, string $url) use ($rows, $resolved) {
            if (! $resolved->has($subject->getMorphClass().'#'.$subject->getKey().'#'.$issue)) {
                $rows->push(compact('issue', 'subject', 'ref', 'who', 'amount', 'since', 'url') + ['label' => __(self::ISSUES[$issue])]);
            }
        };

        Payment::where('payable_type', (new Order)->getMorphClass())->whereIn('status', ['sent', 'not_received'])->with('payable', 'user:id,name')->get()
            ->each(function (Payment $p) use ($add) {
                if ($p->status === 'not_received') {
                    $add('payment_not_received', $p, $p->payable?->reference ?? '—', $p->user?->name ?? '—', $p->amount(), $p->rejected_at ?? $p->updated_at, $p->payable ? route('dashboard.orders.show', $p->payable) : '#');
                } elseif ($p->created_at->lt(now()->subDays(self::CONFIRM_DAYS))) {
                    $add('payment_unconfirmed', $p, $p->payable?->reference ?? '—', $p->user?->name ?? '—', $p->amount(), $p->created_at, $p->payable ? route('dashboard.orders.show', $p->payable) : '#');
                }
            });

        Order::whereNotNull('total_minor')->whereHas('payments', fn ($q) => $q->where('status', 'confirmed'))->with(['payments' => fn ($q) => $q->where('status', 'confirmed'), 'buyer:id,name'])->get()
            ->each(function (Order $o) use ($add) {
                $paid = (int) $o->payments->sum('amount_minor');
                if ($paid !== (int) $o->total_minor && $o->payments->every(fn ($p) => $p->currency === $o->currency)) {
                    $add('payment_amount', $o, $o->reference, $o->buyer?->name ?? '—', Format::money($paid, $o->currency).' of '.Format::money((int) $o->total_minor, $o->currency), $o->payments->max('confirmed_at') ?? $o->updated_at, route('dashboard.orders.show', $o));
                }
            });

        Invoice::where('status', 'issued')->whereDate('due_on', '<', today())->get()
            ->each(fn (Invoice $i) => $add('invoice_overdue', $i, $i->number, $i->client_name, $i->money($i->total_minor), $i->due_on, route('dashboard.invoices.show', $i)));

        ServiceOrder::whereIn('dispute_outcome', ['refund', 'part-refund'])->where('dispute_refund_minor', '>', 0)->with('client:id,name')->get()
            ->each(fn (ServiceOrder $o) => $add('refund_due', $o, $o->reference, $o->client?->name ?? '—', Format::money((int) $o->dispute_refund_minor, $o->currency ?? 'USD'), $o->dispute_settled_at, route('dashboard.service-orders.show', $o)));

        // FR-80: money that arrived through Pesapal but did not settle an invoice (a second payment,
        // a voided invoice, a different amount), or came back after the invoice was marked paid.
        OnlinePayment::where(fn ($q) => $q->where('status', 'completed')->whereNull('applied_at')->whereNull('refund_requested_at'))
            ->orWhere(fn ($q) => $q->where('status', 'reversed')->whereNotNull('applied_at'))
            ->with('payable', 'user:id,name')->get()
            ->each(function (OnlinePayment $p) use ($add) {
                $ref = $p->payable instanceof Invoice ? $p->payable->number : ($p->payable?->reference ?? $p->reference);
                $url = match (true) {
                    $p->payable instanceof Invoice => route('dashboard.invoices.show', $p->payable),
                    $p->payable instanceof Order => route('dashboard.orders.show', $p->payable),
                    default => '#',
                };
                $add($p->status === 'reversed' ? 'online_reversed' : 'online_unapplied', $p, $ref, $p->user?->name ?? '—', $p->money($p->paid_minor ?? $p->amount_minor), $p->completed_at ?? $p->updated_at, $url);
            });

        // FR-84, FR-85: payouts late, held money owed back to a buyer, commission that could not be invoiced.
        Payout::where('status', 'pending')->where('due_at', '<', now())->with('user:id,name', 'payable')->get()
            ->each(fn (Payout $p) => $add('payout_overdue', $p, $p->reference, $p->user?->name ?? '—', $p->money($p->amount_minor), $p->due_at, route('dashboard.payouts')));

        OnlinePayment::where('payable_type', (new Order)->getMorphClass())->where('status', 'completed')->whereNotNull('applied_at')->whereNull('refund_requested_at')
            ->whereHasMorph('payable', [Order::class], fn ($q) => $q->whereIn('status', [OrderStatus::Refunded->value, OrderStatus::Cancelled->value]))
            ->with('payable', 'user:id,name')->get()
            ->each(fn (OnlinePayment $p) => $add('held_refund', $p, $p->payable->reference, $p->user?->name ?? '—', $p->money($p->paid_minor ?? $p->amount_minor), $p->payable->resolved_at ?? $p->payable->updated_at, route('dashboard.orders.show', $p->payable)));

        foreach ([Order::class => 'dashboard.orders.show', ServiceOrder::class => 'dashboard.service-orders.show'] as $class => $route) {
            $class::whereNotNull('commission_charged_at')->get()
                ->filter(fn ($o) => in_array(null, $o->commission['charged'] ?? [], true) && ! isset($o->commission['reversed']))
                ->each(fn ($o) => $add('commission_uninvoiced', $o, $o->reference, '—', Format::money((int) $o->commission_minor, (string) $o->currency), $o->commission_charged_at, route($route, $o)));
        }

        return $rows->sortBy('since')->values();
    }

    public function resolve(User $user, string $issue, Model $subject, string $note): Resolved
    {
        if (! $user->can(Permission::FinanceView->value)) {
            throw new AuthorizationException;
        }
        if (! array_key_exists($issue, self::ISSUES)) {
            throw ValidationException::withMessages(['note' => __('Unknown difference.')]);
        }
        if (mb_strlen(trim($note)) < 10) {
            throw ValidationException::withMessages(['note' => __('Say what you found or did, in at least 10 characters.')]);
        }
        $r = Resolved::firstOrCreate(['subject_type' => $subject->getMorphClass(), 'subject_id' => $subject->getKey(), 'issue' => $issue], ['note' => trim($note), 'resolved_by' => $user->id]);
        $this->auditor->record('finance.resolved', $subject, ['issue' => $issue, 'note' => trim($note)], actor: $user);

        return $r;
    }
}
