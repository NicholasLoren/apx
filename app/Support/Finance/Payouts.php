<?php

namespace App\Support\Finance;

use App\Enums\Permission;
use App\Models\Invoice;
use App\Models\OnlinePayment;
use App\Models\Order;
use App\Models\Payout;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Notifications\PayoutUpdated;
use App\Support\Auditor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Payouts (FR-84, FR-85). When APXTRACT holds money for a seller or provider (an
 * exchange order paid online, or a provider's service order whose invoice the client
 * paid), it is released once the order is complete: a payout is created for what
 * was received, less the commission kept back. Pesapal cannot send money to bank
 * accounts, so finance sends each payout by bank transfer and records it here.
 */
class Payouts
{
    /** Fields of a payee's bank account. */
    public const BANK_FIELDS = ['bank', 'branch', 'account_name', 'account_number', 'swift'];

    public function __construct(private Auditor $auditor) {}

    /** Money APXTRACT received for this order and still holds, in minor units. */
    public static function received(Order|ServiceOrder $order): int
    {
        if ($order instanceof Order) {
            return (int) OnlinePayment::where('payable_type', $order->getMorphClass())->where('payable_id', $order->id)
                ->where('status', 'completed')->whereNotNull('applied_at')->whereNull('refund_requested_at')
                ->sum(DB::raw('coalesce(paid_minor, amount_minor)'));
        }
        if (! $order->profile_id) {
            return 0; // our own services: the money is ours
        }

        return (int) Invoice::where('service_order_id', $order->id)->where('kind', 'service')->where('status', 'paid')->sum('subtotal_minor');
    }

    public static function payee(Order|ServiceOrder $order): ?User
    {
        return $order instanceof Order ? $order->seller : ($order->profile?->owner ?? $order->assignee);
    }

    /** Create the payout for a complete order, once. Null when APXTRACT holds nothing for it. */
    public function release(Order|ServiceOrder $order): ?Payout
    {
        $received = self::received($order);
        $payee = self::payee($order);
        if ($received <= 0 || ! $payee || Payout::whereMorphedTo('payable', $order)->where('status', '!=', 'cancelled')->exists()) {
            return null;
        }
        $base = (int) ($order instanceof Order ? $order->total_minor : ($order->price_minor ?? $received));
        $gross = min($received, $base);
        $kept = ($order->commission['charged']['seller'] ?? null) === 'kept' ? Commission::sellerPart($order) : 0;
        $payout = Payout::create([
            'payable_type' => $order->getMorphClass(), 'payable_id' => $order->getKey(), 'user_id' => $payee->id, 'currency' => $order->currency,
            'gross_minor' => $gross, 'commission_minor' => min($kept, $gross), 'amount_minor' => max(0, $gross - $kept),
            'due_at' => now()->addWeekdays((int) setting('payments.payout_days')),
        ]);
        if ($order instanceof Order) {
            $order->forceFill(['released_at' => now()])->save();
        }
        $this->auditor->record('payout.created', $payout, ['reference' => $payout->reference, 'order' => $order->reference, 'amount' => $payout->money($payout->amount_minor),
            'commission' => $payout->money($payout->commission_minor)], system: true);
        DB::afterCommit(fn () => $payee->notify(new PayoutUpdated($payout, 'due')));

        return $payout;
    }

    /** The order was refunded or cancelled: payouts not sent yet are cancelled. */
    public function cancelFor(Order|ServiceOrder $order, string $reason): void
    {
        Payout::whereMorphedTo('payable', $order)->where('status', 'pending')->get()->each(function (Payout $payout) use ($reason) {
            $payout->update(['status' => 'cancelled', 'cancel_reason' => $reason]);
            $this->auditor->record('payout.cancelled', $payout, ['reference' => $payout->reference, 'reason' => $reason], system: true);
            $payout->user?->notify(new PayoutUpdated($payout, 'cancelled'));
        });
    }

    /** Part of the order was refunded: the payout not sent yet is reduced by that much. */
    public function reduceFor(Order|ServiceOrder $order, int $refundMinor): void
    {
        Payout::whereMorphedTo('payable', $order)->where('status', 'pending')->get()->each(function (Payout $payout) use ($refundMinor) {
            $before = $payout->amount_minor;
            $payout->update(['amount_minor' => max(0, $payout->amount_minor - $refundMinor)]);
            $this->auditor->record('payout.reduced', $payout, ['reference' => $payout->reference, 'from' => $payout->money($before), 'to' => $payout->money($payout->amount_minor)], system: true);
        });
    }

    /** Finance sent the money by bank: record how and the bank's reference. */
    public function send(User $user, Payout $payout, string $method, string $reference): Payout
    {
        $this->allow($user);
        if ($payout->status !== 'pending') {
            throw ValidationException::withMessages(['sentReference' => __('Only a payout still to send can be marked sent.')]);
        }
        $bank = self::bankDetails($payout->user);
        if (! $bank) {
            throw ValidationException::withMessages(['sentReference' => __('The payee has not given their bank details yet. Ask them to add them in My money.')]);
        }
        if (mb_strlen(trim($reference)) < 3) {
            throw ValidationException::withMessages(['sentReference' => __('Give the bank\'s reference for the transfer.')]);
        }
        $payout->update(['status' => 'sent', 'method' => Str::limit(trim($method) ?: 'bank-transfer', 40, ''), 'sent_reference' => Str::limit(trim($reference), 120, ''),
            'sent_at' => now(), 'sent_by' => $user->id, 'bank' => $bank]);
        $this->auditor->record('payout.sent', $payout, ['reference' => $payout->reference, 'amount' => $payout->money($payout->amount_minor), 'bank_reference' => $payout->sent_reference], actor: $user);
        $payout->user?->notify(new PayoutUpdated($payout, 'sent'));

        return $payout;
    }

    public function cancel(User $user, Payout $payout, string $reason): Payout
    {
        $this->allow($user);
        if ($payout->status !== 'pending') {
            throw ValidationException::withMessages(['cancelReason' => __('Only a payout still to send can be cancelled.')]);
        }
        if (mb_strlen(trim($reason)) < 10) {
            throw ValidationException::withMessages(['cancelReason' => __('Say why, in at least 10 characters.')]);
        }
        $payout->update(['status' => 'cancelled', 'cancel_reason' => Str::limit(trim($reason), 500, '')]);
        $this->auditor->record('payout.cancelled', $payout, ['reference' => $payout->reference, 'reason' => trim($reason)], actor: $user);
        $payout->user?->notify(new PayoutUpdated($payout, 'cancelled'));

        return $payout;
    }

    /** The payee's bank details, or null. @return array<string, string>|null */
    public static function bankDetails(?User $user): ?array
    {
        if (! $user || blank($user->payout_details)) {
            return null;
        }
        $details = rescue(fn () => json_decode(decrypt($user->payout_details, false), true), null, false);

        return is_array($details) && filled($details['account_number'] ?? null) ? $details : null;
    }

    /** Save the bank account a person wants payouts sent to. @param array<string, string> $details */
    public function saveBankDetails(User $user, array $details): void
    {
        $clean = array_map(fn ($v) => Str::limit(trim((string) $v), 120, ''), array_intersect_key($details, array_flip(self::BANK_FIELDS)));
        $errors = [];
        foreach (['bank' => __('Enter the bank.'), 'account_name' => __('Enter the name on the account.'), 'account_number' => __('Enter the account number.')] as $key => $message) {
            if (mb_strlen($clean[$key] ?? '') < 2) {
                $errors['bank.'.$key] = $message;
            }
        }
        if (filled($clean['swift'] ?? null) && ! preg_match('/^[A-Z]{6}[A-Z0-9]{2}([A-Z0-9]{3})?$/', strtoupper($clean['swift']))) {
            $errors['bank.swift'] = __('A SWIFT code has 8 or 11 letters and digits, as SBICUGKX.');
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
        $clean['swift'] = strtoupper($clean['swift'] ?? '');
        $user->forceFill(['payout_details' => encrypt(json_encode($clean), false), 'payout_details_at' => now()])->save();
        $this->auditor->record('user.payout_details_changed', $user, ['bank' => $clean['bank'], 'account' => '…'.substr($clean['account_number'], -4)], actor: $user);
    }

    private function allow(User $user): void
    {
        if (! $user->can(Permission::PayoutsSend->value)) {
            throw new AuthorizationException;
        }
    }
}
