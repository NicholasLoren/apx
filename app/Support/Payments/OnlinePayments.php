<?php

namespace App\Support\Payments;

use App\Enums\Permission;
use App\Models\Invoice;
use App\Models\Listing;
use App\Models\OnlinePayment;
use App\Models\User;
use App\Notifications\InvoiceIssued;
use App\Support\Auditor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Paying our invoices online through Pesapal (FR-80, D-35).
 *
 * The client is sent to Pesapal's page and comes back to the invoice. Nothing is
 * believed from the browser: the invoice is marked paid only after we ask Pesapal
 * for the payment's status (on its notification, on the way back, or on the
 * scheduled check) and the amount and currency match. A payment that cannot be
 * applied (the invoice was paid or voided meanwhile, a different amount) is kept
 * and listed in Reconciliation for finance to refund or match.
 */
class OnlinePayments
{
    public function __construct(private Pesapal $pesapal, private Auditor $auditor) {}

    public function enabled(): bool
    {
        return (bool) setting('payments.enabled') && $this->pesapal->configured();
    }

    /** Whether this person may pay this invoice online now. */
    public function canPay(User $user, Invoice $invoice): bool
    {
        return $this->enabled() && $invoice->status === 'issued' && $invoice->client_id === $user->id;
    }

    /** Start paying an invoice. Returns the Pesapal page to send the person to. */
    public function start(User $user, Invoice $invoice): string
    {
        if (! $this->canPay($user, $invoice)) {
            throw new AuthorizationException;
        }
        $amount = $invoice->total_minor / (10 ** $this->decimals($invoice->currency));
        $payment = OnlinePayment::create([
            'reference' => Str::limit('APX-'.$invoice->number.'-'.Str::upper(Str::random(6)), 50, ''),
            'payable_type' => $invoice->getMorphClass(), 'payable_id' => $invoice->id, 'user_id' => $user->id,
            'environment' => $this->pesapal->environment(), 'amount_minor' => $invoice->total_minor, 'currency' => $invoice->currency,
        ]);
        [$first, $last] = array_pad(explode(' ', trim($user->name), 2), 2, '');
        try {
            $page = $this->pesapal->submit([
                'reference' => $payment->reference, 'amount' => $amount, 'currency' => $invoice->currency,
                'description' => __('Invoice :number, :site', ['number' => $invoice->number, 'site' => config('app.name')]),
                'callback_url' => route('payments.pesapal.return'),
                'cancellation_url' => route('dashboard.invoices.show', $invoice),
                'email' => $user->email, 'phone' => $user->phone, 'first_name' => $first, 'last_name' => $last,
                'country' => setting('formats.phone_country', 'UG'),
            ]);
        } catch (PesapalException $e) {
            $payment->update(['status' => 'failed', 'problem' => Str::limit($e->getMessage(), 250)]);
            throw ValidationException::withMessages(['pay' => __('Pesapal could not start the payment: :error', ['error' => $e->getMessage()])]);
        }
        $payment->update(['tracking_id' => $page['tracking_id']]);
        $this->auditor->record('payment.started', $invoice, ['reference' => $payment->reference, 'amount' => $payment->money()], actor: $user);

        return $page['redirect_url'];
    }

    /** Ask Pesapal where a payment stands, keep the answer, and apply it once paid. */
    public function refresh(OnlinePayment $payment): OnlinePayment
    {
        if (blank($payment->tracking_id)) {
            return $payment;
        }
        $answer = $this->pesapal->status($payment->tracking_id);
        if (filled($answer['reference']) && $answer['reference'] !== $payment->reference) {
            // Not ours: never apply another order's result to this one.
            $payment->update(['problem' => __('Pesapal returned a different order for this tracking id.'), 'checked_at' => now()]);

            return $payment;
        }
        $was = $payment->status;
        $payment->fill([
            'status' => $answer['status'],
            'method' => Str::limit((string) $answer['method'], 60, '') ?: $payment->method,
            'account' => Str::limit((string) $answer['account'], 60, '') ?: $payment->account,
            'confirmation_code' => $answer['confirmation_code'] ?: $payment->confirmation_code,
            'paid_minor' => $answer['amount'] !== null && $answer['status'] !== 'pending' ? (int) round($answer['amount'] * 10 ** $this->decimals($answer['currency'] ?? $payment->currency)) : $payment->paid_minor,
            'paid_currency' => $answer['currency'] ?: $payment->paid_currency,
            'checked_at' => now(),
        ]);
        if ($answer['status'] === 'failed') {
            $payment->problem = Str::limit((string) ($answer['description'] ?: __('The payment did not go through.')), 250);
        }
        if ($answer['status'] === 'completed' && $was !== 'completed') {
            $payment->completed_at = now();
        }
        if ($answer['status'] === 'reversed' && $was !== 'reversed') {
            $payment->problem = $payment->applied_at ? __('Reversed after the invoice was marked paid. The invoice still shows paid: check with Pesapal and the client.') : __('Reversed by Pesapal.');
            $this->auditor->record('payment.reversed', $payment->payable, ['reference' => $payment->reference], system: true);
        }
        $payment->save();

        if ($payment->status === 'completed' && ! $payment->applied_at) {
            $this->apply($payment);
        }

        return $payment->fresh();
    }

    /** Check payments still waiting, in case a notification from Pesapal never arrived. Returns how many changed. */
    public function checkPending(): int
    {
        $changed = 0;
        OnlinePayment::where('status', 'pending')->whereNotNull('tracking_id')->where('created_at', '>', now()->subDays(3))
            ->where(fn ($q) => $q->whereNull('checked_at')->orWhere('checked_at', '<', now()->subMinutes(10)))
            ->orderBy('id')->limit(200)->get()
            ->each(function (OnlinePayment $p) use (&$changed) {
                try {
                    $changed += $this->refresh($p)->status !== 'pending' ? 1 : 0;
                } catch (PesapalException $e) {
                    report($e);
                }
            });

        return $changed;
    }

    /** Ask Pesapal to give a payment back in full (only finance; Pesapal then needs approval in the merchant account). */
    public function refund(User $user, OnlinePayment $payment, string $note): void
    {
        if (! $user->can(Permission::InvoicesIssue->value) || ! $user->can(Permission::FinanceView->value)) {
            throw new AuthorizationException;
        }
        if (! $payment->refundable()) {
            throw ValidationException::withMessages(['refundNote' => __('Only a completed payment not refunded yet can be refunded.')]);
        }
        if (mb_strlen(trim($note)) < 10) {
            throw ValidationException::withMessages(['refundNote' => __('Say why, in at least 10 characters.')]);
        }
        $minor = $payment->paid_minor ?? $payment->amount_minor;
        try {
            $this->pesapal->refund($payment->confirmation_code, $minor / (10 ** $this->decimals($payment->paid_currency ?? $payment->currency)), $user->email, trim($note));
        } catch (PesapalException $e) {
            throw ValidationException::withMessages(['refundNote' => __('Pesapal refused the refund: :error', ['error' => $e->getMessage()])]);
        }
        $payment->update(['refund_minor' => $minor, 'refund_requested_at' => now(), 'refund_requested_by' => $user->id, 'refund_note' => Str::limit(trim($note), 250)]);
        $this->auditor->record('payment.refund_requested', $payment->payable, ['reference' => $payment->reference, 'amount' => $payment->money($minor), 'note' => trim($note)], actor: $user);
    }

    /** Mark the invoice paid from a completed payment, if everything matches. */
    private function apply(OnlinePayment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $payment = OnlinePayment::lockForUpdate()->find($payment->id);
            $invoice = $payment->payable instanceof Invoice ? Invoice::lockForUpdate()->find($payment->payable_id) : null;
            if (! $invoice || $payment->applied_at) {
                return;
            }
            $problem = match (true) {
                $invoice->status === 'paid' => __('The invoice was already paid: this is a second payment. Refund it.'),
                $invoice->status === 'void' => __('The invoice was voided. Refund the payment.'),
                $payment->paid_currency && $payment->paid_currency !== $invoice->currency => __('Paid in :paid, invoiced in :invoiced. Match it by hand.', ['paid' => $payment->paid_currency, 'invoiced' => $invoice->currency]),
                $payment->paid_minor !== null && $payment->paid_minor !== (int) $invoice->total_minor => __('Paid :paid, invoiced :invoiced. Match it by hand.', ['paid' => $payment->money($payment->paid_minor), 'invoiced' => $invoice->money($invoice->total_minor)]),
                default => null,
            };
            if ($problem) {
                $payment->update(['problem' => $problem]);

                return;
            }
            $invoice->update(['status' => 'paid', 'paid_on' => today()->toDateString(), 'paid_method' => 'pesapal',
                'paid_ref' => Str::limit(trim($payment->confirmation_code.' '.($payment->method ? '('.$payment->method.')' : '')), 120, ''), 'recorded_by' => null]);
            $payment->update(['applied_at' => now(), 'problem' => null]);
            $this->auditor->record('invoice.paid', $invoice, ['number' => $invoice->number, 'method' => 'pesapal', 'reference' => $payment->confirmation_code], system: true);
            DB::afterCommit(fn () => $invoice->client?->notify(new InvoiceIssued($invoice, receipt: true)));
        });
    }

    private function decimals(string $currency): int
    {
        return Listing::CURRENCIES[$currency] ?? 2;
    }
}
