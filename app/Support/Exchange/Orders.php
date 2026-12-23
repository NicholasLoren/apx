<?php

namespace App\Support\Exchange;

use App\Enums\OrderStatus;
use App\Enums\Permission;
use App\Models\Consultation;
use App\Models\Listing;
use App\Models\OnlinePayment;
use App\Models\Order;
use App\Models\OrderMessage;
use App\Models\OrderProposal;
use App\Models\OrderRating;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\LargeOrderAlert;
use App\Notifications\OrderUpdated;
use App\Support\Auditor;
use App\Support\Finance\Commission;
use App\Support\Finance\Settlement;
use App\Support\Identity\Kyc;
use App\Support\Identity\Levels;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The exchange order flow (FR-73 to FR-76, docs/09-p2p-exchange.md step A):
 * start an order from an offer, propose and accept terms, pay (FR-86: the
 * buyer pays the seller by bank or card and records it, the seller confirms
 * it arrived), hand over, confirm receipt or dispute, rate. Every step writes
 * a system message in the order chat, is audited, and tells the other side.
 * APXTRACT never holds the money until protected payment (FR-85) exists.
 *
 * Terms (`$terms`): quantity, price (major units, e.g. 2850.5), payment_method,
 * handover, inspection_days, terms (free text).
 */
class Orders
{
    public const MAX_INSPECTION_DAYS = 30;

    public function __construct(private Auditor $auditor, private Commission $commission, private Settlement $settlement) {}

    public function start(User $buyer, Listing $listing, array $terms, ?string $note = null): Order
    {
        $this->allow($buyer->can('orders.create'));
        if ($listing->owner_id === $buyer->id) {
            throw ValidationException::withMessages(['quantity' => __('This is your own offer.')]);
        }
        if (! $listing->takesOrders()) {
            throw ValidationException::withMessages(['quantity' => __('This offer is not taking orders right now.')]);
        }
        if (self::blocked($buyer, $listing->owner)) {
            throw ValidationException::withMessages(['quantity' => __('You cannot order from this seller.')]);
        }
        $key = 'orders.start:'.$buyer->id;
        if (RateLimiter::tooManyAttempts($key, 10)) {
            throw ValidationException::withMessages(['quantity' => __('You have started many orders in the last hour. Try again later.')]);
        }
        RateLimiter::hit($key, 3600);

        $clean = $this->checkTerms($listing, $terms, 'quantity');

        return DB::transaction(function () use ($buyer, $listing, $clean, $note) {
            $order = Order::create([
                'status' => OrderStatus::PendingConfirmation,
                'buyer_id' => $buyer->id,
                'seller_id' => $listing->owner_id,
                'listing_id' => $listing->id,
                'title' => $listing->title,
                'unit' => $listing->price_unit,
                'currency' => $listing->currency ?: setting('formats.currency'),
                'buyer_read_at' => now(),
            ]);
            $proposal = $order->proposals()->create($clean + ['user_id' => $buyer->id]);
            $this->system($order, __(':name placed the order and proposed ', ['name' => $buyer->name]).$proposal->summary($order).'.');
            if (filled($note)) {
                $this->write($buyer, $order, $note);
            }
            $this->auditor->record('order.created', $order, ['reference' => $order->reference, 'listing' => $listing->id]);
            $this->tell($order, $buyer, 'placed');

            return $order;
        });
    }

    /** A counteroffer (FR-73): the new terms replace the ones on the table until someone accepts. */
    public function propose(User $user, Order $order, array $terms): OrderProposal
    {
        $this->allowParty($user, $order);
        $this->expect($order, [OrderStatus::PendingConfirmation], __('Terms can only change before both sides agree.'));
        $listing = $order->listing ?? throw ValidationException::withMessages(['quantity' => __('The offer is no longer available.')]);
        $clean = $this->checkTerms($listing, $terms, 'quantity');

        return DB::transaction(function () use ($user, $order, $clean) {
            $proposal = $order->proposals()->create($clean + ['user_id' => $user->id]);
            $this->system($order, __(':name proposed ', ['name' => $user->name]).$proposal->summary($order).'.');
            $this->auditor->record('order.proposed', $order, ['proposal' => $proposal->id]);
            $this->tell($order, $user, 'proposed');

            return $proposal;
        });
    }

    /** Agreement (FR-73): the other side accepts the terms on the table. Stock is set aside. */
    public function accept(User $user, Order $order, int $proposalId): Order
    {
        $this->allowParty($user, $order);

        return DB::transaction(function () use ($user, $order, $proposalId) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $this->expect($order, [OrderStatus::PendingConfirmation], __('This order is no longer waiting for agreement.'));
            $proposal = $order->proposals()->reorder('id', 'desc')->first();
            if (! $proposal || $proposal->id !== $proposalId) {
                throw ValidationException::withMessages(['accept' => __('The terms changed while you were reading. Check the latest proposal.')]);
            }
            if ($proposal->user_id === $user->id) {
                throw ValidationException::withMessages(['accept' => __('Wait for the other side to accept your proposal.')]);
            }

            $this->checkLevelLimits($order, $proposal->totalMinor()); // FR-113

            $listing = $order->listing_id ? Listing::whereKey($order->listing_id)->lockForUpdate()->first() : null;
            if ($listing && $listing->quantity !== null) {
                if ($proposal->quantity > $listing->quantity + 0.0005) {
                    throw ValidationException::withMessages(['accept' => __('Only ').$listing->quantityLabel($listing->quantity).__(' is left. Propose a smaller quantity.')]);
                }
                $listing->forceFill(['quantity' => round($listing->quantity - $proposal->quantity, 3)])->save();
            }

            $proposal->update(['accepted_at' => now()]);
            $order->update([
                'status' => OrderStatus::AwaitingPayment,
                'quantity' => $proposal->quantity,
                'price_minor' => $proposal->price_minor,
                'total_minor' => $proposal->totalMinor(),
                'payment_method' => $proposal->payment_method,
                'handover' => $proposal->handover,
                'inspection_days' => $proposal->inspection_days,
                'terms' => $proposal->terms,
                'agreed_at' => now(),
                'pay_by' => now()->addDays((int) setting('exchange.payment_days')),
            ]);
            $this->system($order, __(':name accepted. Terms agreed: ', ['name' => $user->name]).$proposal->summary($order).__('. Reference :reference.', ['reference' => $order->reference])
                .__(' Next, the seller adds their :payment_method_name details here. The buyer pays :total_minor by :date and records the payment with proof; the seller confirms the money arrived before handing over.', ['payment_method_name' => $order->paymentMethodName(), 'total_minor' => $order->money($order->total_minor), 'date' => $order->pay_by->apxDate()]));
            $this->commission->fix($order, (int) $order->total_minor); // FR-83: the rule in force when agreed
            $this->auditor->record('order.agreed', $order, ['reference' => $order->reference, 'total_minor' => $order->total_minor, 'currency' => $order->currency]);
            $this->tell($order, $user, 'agreed');
            $this->alertLarge($order);

            return $order;
        });
    }

    /**
     * FR-113: while identity checks are on, an order in the default currency
     * above a party's level limit waits until that party verifies further.
     */
    private function checkLevelLimits(Order $order, int $total): void
    {
        if (! Kyc::open() || $order->currency !== setting('formats.currency')) {
            return;
        }
        $order->loadMissing('buyer', 'seller');
        foreach (['buyer' => $order->buyer, 'seller' => $order->seller] as $side => $party) {
            $limit = $party ? Levels::orderLimit($party) : null;
            if ($limit !== null && $total > $limit) {
                $what = $party->identity_verified_at ? __('verify as a business, producer, supplier or service provider') : __('verify their identity');
                throw ValidationException::withMessages(['accept' => __('Orders over :limit need the :side to :what first (Dashboard → Verify your identity).', ['limit' => $order->money($limit), 'side' => $side, 'what' => $what])]);
            }
        }
    }

    /** FR-113: tell the people who settle disputes about an unusually large order. */
    private function alertLarge(Order $order): void
    {
        $over = (float) setting('exchange.alert_over');
        if ($over <= 0 || $order->currency !== setting('formats.currency')) {
            return;
        }
        $limit = (int) round($over * 10 ** (Listing::CURRENCIES[$order->currency] ?? 2));
        if ((int) $order->total_minor <= $limit) {
            return;
        }
        foreach (Consultation::team() as $member) {
            if ($member->can(Permission::OrdersResolve->value) && ! $order->involves($member)) {
                $member->notify(new LargeOrderAlert($order));
            }
        }
        $this->auditor->record('order.large_alert', $order, ['total_minor' => $order->total_minor, 'currency' => $order->currency]);
    }

    public function cancel(User $user, Order $order, ?string $reason): Order
    {
        $this->allowParty($user, $order);
        $this->expect($order, [OrderStatus::PendingConfirmation, OrderStatus::AwaitingPayment], __('Money may have changed hands, so this order can no longer be cancelled here. Open a dispute instead.'));
        if ($order->status === OrderStatus::AwaitingPayment && blank($reason)) {
            throw ValidationException::withMessages(['reason' => __('Say why you are cancelling an agreed order.')]);
        }

        return DB::transaction(function () use ($user, $order, $reason) {
            $this->release($order);
            $order->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => now(), 'cancelled_by' => $user->id, 'cancel_reason' => $reason ? Str::limit(trim($reason), 500, '') : null]);
            $this->system($order, __(':name cancelled the order.', ['name' => $user->name]).($reason ? ' Reason: '.trim($reason) : ''));
            $this->auditor->record('order.cancelled', $order, ['reason' => $reason]);
            $this->tell($order, $user, 'cancelled');

            return $order;
        });
    }

    /**
     * FR-86: the seller gives the buyer their bank or card payment details.
     * Changing them afterwards warns the buyer: a changed account number is
     * the usual way payments are stolen.
     */
    public function setPaymentDetails(User $seller, Order $order, string $details): Order
    {
        $this->allow($order->seller_id === $seller->id && $seller->grant('orders.update') !== null);
        $this->expect($order, [OrderStatus::AwaitingPayment], __('Payment details can only change while the order waits for payment.'));
        $details = trim($details);
        if (mb_strlen($details) < 10 || mb_strlen($details) > 1000) {
            throw ValidationException::withMessages(['paymentDetails' => __('Give the account name, bank, account number and branch or SWIFT code, or how to pay by card (10 to 1,000 characters).')]);
        }
        if ($details === $order->payment_details) {
            return $order;
        }

        return DB::transaction(function () use ($seller, $order, $details) {
            $changed = filled($order->payment_details);
            $order->update(['payment_details' => $details, 'payment_details_at' => now()]);
            $this->system($order, $changed
                ? "Warning: {$seller->name} changed the payment details. Before paying, confirm the new details with the seller by a phone number you already know, not one given in this chat. New details:\n{$details}"
                : "{$seller->name} added the payment details:\n{$details}");
            $this->auditor->record('order.payment_details', $order, ['changed' => $changed]);
            $this->tell($order, $seller, $changed ? 'payment_details_changed' : 'payment_details');

            return $order;
        });
    }

    /**
     * FR-86: the buyer records that they paid, with the bank or card reference
     * and proof. The seller must confirm the money arrived; proof alone never
     * moves the order to handover.
     *
     * @param  array{paid_on?: ?string, reference?: ?string, note?: ?string}  $data
     * @param  list<UploadedFile>  $proof
     */
    public function recordPayment(User $buyer, Order $order, array $data, array $proof): Payment
    {
        $this->allow($order->buyer_id === $buyer->id && $buyer->grant('orders.update') !== null);
        $this->expect($order, [OrderStatus::AwaitingPayment], __('The order is not waiting for payment.'));
        if (blank($order->payment_details)) {
            throw ValidationException::withMessages(['paymentReference' => __('Wait for the seller to add their payment details.')]);
        }
        $reference = trim((string) ($data['reference'] ?? ''));
        $paidOn = filled($data['paid_on'] ?? null) ? rescue(fn () => Carbon::parse((string) $data['paid_on']), null, false) : null;
        $errors = [];
        if ($reference === '' || mb_strlen($reference) > 120) {
            $errors['paymentReference'] = __('Give the reference on your bank transfer or card receipt.');
        }
        if (! $paidOn || $paidOn->isFuture() || $paidOn->lt($order->agreed_at->copy()->startOfDay())) {
            $errors['paidOn'] = __('Give the date you paid: not before the terms were agreed, and not in the future.');
        }
        if (! $proof) {
            $errors['proofFiles'] = __('Attach the transfer confirmation or card receipt (photo or PDF).');
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return DB::transaction(function () use ($buyer, $order, $reference, $paidOn, $data, $proof) {
            $payment = $order->payments()->create([
                'psp' => 'manual', 'method' => $order->payment_method, 'amount_minor' => $order->total_minor, 'currency' => $order->currency,
                'status' => 'sent', 'psp_ref' => $reference, 'paid_on' => $paidOn->toDateString(),
                'note' => filled($data['note'] ?? null) ? Str::limit(trim($data['note']), 1000, '') : null, 'user_id' => $buyer->id,
            ]);
            foreach ($proof as $file) {
                $payment->addMedia($file->getRealPath())->usingFileName(Str::random(40).'.'.strtolower($file->guessExtension() ?: $file->getClientOriginalExtension()))
                    ->usingName(Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 120, ''))->toMediaCollection('proof');
            }
            $order->update(['status' => OrderStatus::PaymentProcessing]);
            $this->system($order, __(':name recorded a payment of :amount by :method_name on :date, reference :reference. The seller checks that it arrived in their account before handing over.', ['name' => $buyer->name, 'amount' => $payment->amount(), 'method_name' => $payment->methodName(), 'date' => $paidOn->apxDate(), 'reference' => $reference]));
            $this->auditor->record('order.payment_sent', $order, ['payment' => $payment->id, 'amount_minor' => $payment->amount_minor]);
            $this->tell($order, $buyer, 'paid');

            return $payment;
        });
    }

    /** FR-86: the seller confirms the money is in their account. Handover can start. */
    public function confirmPayment(User $seller, Order $order): Order
    {
        $this->allow($order->seller_id === $seller->id && $seller->grant('orders.update') !== null);
        $this->expect($order, [OrderStatus::PaymentProcessing], __('There is no payment waiting for your confirmation.'));

        return DB::transaction(function () use ($seller, $order) {
            $order->latestPayment()?->update(['status' => 'confirmed', 'confirmed_by' => $seller->id, 'confirmed_at' => now()]);
            $order->update(['status' => OrderStatus::AwaitingDelivery, 'paid_at' => now()]);
            $this->system($order, __(':name confirmed the payment arrived. Next: the handover (:handover).', ['name' => $seller->name, 'handover' => $order->handoverName($order->handover)]));
            $this->auditor->record('order.payment_confirmed', $order);
            $this->settlement->paid($order);
            $this->tell($order, $seller, 'payment_confirmed');

            return $order;
        });
    }

    /**
     * FR-85: Pesapal confirmed the buyer paid APXTRACT online. The money is held until the
     * order is complete; the seller can hand over now. Called by OnlinePayments, never by a person.
     */
    public function paidOnline(Order $order, OnlinePayment $online): Payment
    {
        $payment = $order->payments()->create([
            'psp' => 'pesapal', 'method' => 'pesapal', 'amount_minor' => $order->total_minor, 'currency' => $order->currency,
            'status' => 'confirmed', 'psp_ref' => $online->confirmation_code ?: $online->reference, 'paid_on' => today()->toDateString(),
            'user_id' => $online->user_id, 'confirmed_at' => now(), 'raw' => ['online_payment' => $online->id, 'method' => $online->method],
        ]);
        $order->update(['status' => OrderStatus::AwaitingDelivery, 'paid_at' => now()]);
        $this->system($order, __('The buyer paid :amount online through Pesapal. :app holds the money until the buyer confirms receipt or the inspection window ends, then pays the seller. Next: the handover (:handover).',
            ['amount' => $online->money($online->paid_minor ?? $online->amount_minor), 'app' => config('app.name'), 'handover' => $order->handoverName($order->handover)]));
        $this->auditor->record('order.paid_online', $order, ['reference' => $online->reference, 'amount_minor' => $online->paid_minor], system: true);
        $this->tell($order, null, 'payment_confirmed');
        $this->settlement->paid($order);

        return $payment;
    }

    /** FR-86: the money has not arrived. The order goes back to waiting for payment. */
    public function paymentNotReceived(User $seller, Order $order, string $reason): Order
    {
        $this->allow($order->seller_id === $seller->id && $seller->grant('orders.update') !== null);
        $this->expect($order, [OrderStatus::PaymentProcessing], __('There is no payment waiting for your confirmation.'));
        if (mb_strlen(trim($reason)) < 10) {
            throw ValidationException::withMessages(['notReceivedReason' => __('Say what you see in your account (at least 10 characters).')]);
        }

        return DB::transaction(function () use ($seller, $order, $reason) {
            $order->latestPayment()?->update(['status' => 'not_received', 'rejected_at' => now(), 'reject_reason' => Str::limit(trim($reason), 1000, '')]);
            $order->update(['status' => OrderStatus::AwaitingPayment]);
            $this->system($order, __(':name has not received the payment: ', ['name' => $seller->name]).trim($reason).__(' Bank transfers can take a few days. The buyer can record the payment again, or either side can open a dispute.'));
            $this->auditor->record('order.payment_not_received', $order, ['reason' => trim($reason)]);
            $this->tell($order, $seller, 'payment_not_received');

            return $order;
        });
    }

    /** FR-75: the seller has handed over or done the work. The inspection window starts. */
    public function fulfil(User $seller, Order $order, ?string $note, array $files = []): Order
    {
        $this->allow($order->seller_id === $seller->id && $seller->grant('orders.update') !== null);
        $this->expect($order, [OrderStatus::AwaitingDelivery], __('The order is not waiting for delivery.'));

        return DB::transaction(function () use ($seller, $order, $note, $files) {
            $order->update(['status' => OrderStatus::UnderInspection, 'fulfilled_at' => now(), 'inspection_ends_at' => now()->addDays($order->inspection_days)]);
            $window = $order->inspection_days > 0 ? __(' The buyer has until :date to inspect and confirm, or to open a dispute.', ['date' => $order->inspection_ends_at->apxDate()]) : __(' The buyer can now confirm receipt or open a dispute.');
            $this->system($order, __(':name marked the order as handed over (:handover).', ['name' => $seller->name, 'handover' => $order->handoverName($order->handover)]).$window);
            if (filled($note) || $files) {
                $this->write($seller, $order, $note ?: __('Handover documents.'), $files);
            }
            $this->auditor->record('order.fulfilled', $order);
            $this->tell($order, $seller, 'fulfilled');

            return $order;
        });
    }

    public function confirmReceipt(User $buyer, Order $order): Order
    {
        $this->allow($order->buyer_id === $buyer->id && $buyer->grant('orders.update') !== null);
        $this->expect($order, [OrderStatus::AwaitingDelivery, OrderStatus::UnderInspection], __('The order is not waiting for you to confirm receipt.'));

        return DB::transaction(function () use ($buyer, $order) {
            $order->update(['status' => OrderStatus::Completed, 'completed_at' => now(), 'fulfilled_at' => $order->fulfilled_at ?? now()]);
            $this->system($order, __(':name confirmed receipt. The order is complete. You can now rate each other.', ['name' => $buyer->name]));
            $this->auditor->record('order.completed', $order, ['by' => 'buyer']);
            $this->settlement->completed($order);
            $this->tell($order, $buyer, 'completed');

            return $order;
        });
    }

    /**
     * FR-86: a day before the pay-by date the buyer is reminded; once it passes
     * both sides are told, and the seller that they may cancel. Each once.
     * Payment details the seller has not given yet are the seller's to chase,
     * so an order without them is left alone. @return array{reminded: int, overdue: int}
     */
    public function paymentReminders(): array
    {
        $counts = ['reminded' => 0, 'overdue' => 0];
        $waiting = fn () => Order::where('status', OrderStatus::AwaitingPayment)->whereNotNull('payment_details')->whereNotNull('pay_by');

        $waiting()->whereNull('payment_reminded_at')->where('pay_by', '>', now())->where('pay_by', '<=', now()->addDay())
            ->each(function (Order $order) use (&$counts) {
                $order->update(['payment_reminded_at' => now()]);
                $order->buyer?->notify(new OrderUpdated($order, 'payment_due'));
                $counts['reminded']++;
            });

        $waiting()->whereNull('payment_overdue_at')->where('pay_by', '<=', now())
            ->each(function (Order $order) use (&$counts) {
                $order->update(['payment_overdue_at' => now()]);
                $this->system($order, __('The date to pay by has passed without a payment recorded. The buyer can still pay and record it; the seller may now cancel the order, giving a reason.'));
                $this->tell($order, null, 'payment_overdue');
                $counts['overdue']++;
            });

        return $counts;
    }

    /** FR-75: completes orders whose inspection window ended without a dispute. @return int how many */
    public function completeInspected(): int
    {
        $count = 0;
        Order::where('status', OrderStatus::UnderInspection)->where('inspection_ends_at', '<=', now())->each(function (Order $order) use (&$count) {
            DB::transaction(function () use ($order) {
                $order->update(['status' => OrderStatus::Completed, 'completed_at' => now()]);
                $this->system($order, __('The inspection window ended without a dispute, so the order is complete. You can now rate each other.'));
                $this->auditor->record('order.completed', $order, ['by' => 'inspection_window'], system: true);
                $this->settlement->completed($order);
                $this->tell($order, null, 'completed');
            });
            $count++;
        });

        return $count;
    }

    public function dispute(User $user, Order $order, string $reason): Order
    {
        $this->allowParty($user, $order);
        $this->expect($order, [OrderStatus::AwaitingPayment, OrderStatus::PaymentProcessing, OrderStatus::AwaitingDelivery, OrderStatus::UnderInspection], __('Only an agreed order that is not finished can be disputed.'));
        if (mb_strlen(trim($reason)) < 20) {
            throw ValidationException::withMessages(['reason' => __('Describe the problem in at least 20 characters.')]);
        }

        return DB::transaction(function () use ($user, $order, $reason) {
            $order->update(['status' => OrderStatus::Disputed, 'disputed_at' => now(), 'disputed_by' => $user->id, 'dispute_reason' => trim($reason)]);
            $this->system($order, __(':name opened a dispute: ', ['name' => $user->name]).trim($reason).__(' Our team will look at the order and its chat, and may ask both of you for evidence here.'));
            $this->auditor->record('order.disputed', $order, ['reason' => trim($reason)]);
            $this->tell($order, $user, 'disputed');
            Notification::send(self::resolvers(), new OrderUpdated($order, 'disputed', forTeam: true));

            return $order;
        });
    }

    /**
     * Staff settle a dispute (FR-72): completed, cancelled (no money moved), or
     * refunded (the seller paid the buyer back, which staff record here). A
     * cancelled or refunded order puts its stock back on the offer.
     */
    public function resolve(User $staff, Order $order, string $outcome, string $note): Order
    {
        $this->allow($staff->can(Permission::OrdersResolve->value) && ! $order->involves($staff));
        $this->expect($order, [OrderStatus::Disputed], __('The order is not in dispute.'));
        if (! in_array($outcome, ['completed', 'cancelled', 'refunded'], true) || mb_strlen(trim($note)) < 10) {
            throw ValidationException::withMessages(['resolution' => __('Choose an outcome and explain it in at least 10 characters.')]);
        }

        return DB::transaction(function () use ($staff, $order, $outcome, $note) {
            if ($outcome !== 'completed') {
                $this->release($order);
            }
            if ($outcome === 'refunded') {
                $order->payments()->whereIn('status', ['sent', 'confirmed'])->update(['status' => 'refunded']);
            }
            $order->update([
                'status' => match ($outcome) {
                    'completed' => OrderStatus::Completed, 'refunded' => OrderStatus::Refunded, default => OrderStatus::Cancelled
                },
                $outcome === 'completed' ? 'completed_at' : 'cancelled_at' => now(),
                'resolution' => trim($note), 'resolved_by' => $staff->id, 'resolved_at' => now(),
            ]);
            $this->system($order, config('app.name').__(' settled the dispute: the order is ').match ($outcome) {
                'completed' => 'complete', 'refunded' => 'refunded', default => 'cancelled'
            }.'. '.trim($note));
            $this->auditor->record('order.resolved', $order, ['outcome' => $outcome, 'note' => trim($note)]);
            $outcome === 'completed' ? $this->settlement->completed($order) : $this->settlement->undone($order, $outcome);
            $this->tell($order, $staff, 'resolved');

            return $order;
        });
    }

    /** FR-76: one rating each, after completion. */
    public function rate(User $user, Order $order, int $stars, ?string $comment): OrderRating
    {
        $this->allowParty($user, $order);
        $this->expect($order, [OrderStatus::Completed], __('Rate the order once it is complete.'));
        if ($stars < 1 || $stars > 5) {
            throw ValidationException::withMessages(['stars' => __('Choose 1 to 5 stars.')]);
        }
        if ($order->ratings()->where('rater_id', $user->id)->exists()) {
            throw ValidationException::withMessages(['stars' => __('You have already rated this order.')]);
        }

        $rating = $order->ratings()->create([
            'rater_id' => $user->id, 'ratee_id' => $order->counterpart($user)?->id,
            'stars' => $stars, 'comment' => filled($comment) ? Str::limit(trim($comment), 1000, '') : null,
        ]);
        Reputation::forget($order->counterpart($user));
        $this->auditor->record('order.rated', $order, ['stars' => $stars]);

        return $rating;
    }

    /**
     * A chat message (FR-74) from a party, or from staff who settle disputes.
     *
     * @param  list<UploadedFile>  $files
     */
    public function post(User $user, Order $order, ?string $body, array $files = [], ?UploadedFile $voice = null): OrderMessage
    {
        $this->allow(($order->involves($user) && $user->grant('orders.update') !== null) || $user->can(Permission::OrdersResolve->value));
        $body = trim((string) $body);
        if ($voice && ! setting('exchange.voice_notes')) {
            throw ValidationException::withMessages(['voice' => __('Voice notes are turned off.')]);
        }
        // Checked by content, not by the name or type the browser claims.
        if ($voice && ! in_array((new \finfo(FILEINFO_MIME_TYPE))->file($voice->getRealPath()), OrderMessage::VOICE_TYPES, true)) {
            throw ValidationException::withMessages(['voice' => __('That recording could not be read. Try again, or attach it as a file.')]);
        }
        if ($body === '' && ! $files && ! $voice) {
            throw ValidationException::withMessages(['body' => __('Write a message or attach a file.')]);
        }
        $key = 'orders.post:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 30)) {
            throw ValidationException::withMessages(['body' => __('You are sending messages very fast. Wait a minute.')]);
        }
        RateLimiter::hit($key, 60);

        $previous = $order->messages()->where('user_id', $user->id)->reorder('id', 'desc')->value('created_at');
        $message = $this->write($user, $order, $body, $files, $voice);
        $this->markRead($user, $order);

        // Tell the other side in the bell, once per burst: only if they had read up to the sender's last message.
        $other = $order->counterpart($user);
        $seen = $other ? ($other->id === $order->buyer_id ? $order->buyer_read_at : $order->seller_read_at) : null;
        if ($other && $order->involves($user) && (! $previous || ($seen && $seen->gte($previous)))) {
            $other->notify(new OrderUpdated($order, 'message', actor: $user));
        } elseif (! $order->involves($user)) {
            $this->tell($order, $user, 'message'); // staff wrote: both sides should know
        }

        return $message;
    }

    /** @param list<UploadedFile> $files */
    private function write(User $user, Order $order, string $body, array $files = [], ?UploadedFile $voice = null): OrderMessage
    {
        $body = trim($body);
        $message = $order->messages()->create(['user_id' => $user->id, 'party' => $order->role($user) ?? 'staff', 'body' => Str::limit($body, 4000, ''), 'flags' => self::contactFlags($body) ?: null]);
        foreach ($files as $file) {
            $message->addMedia($file->getRealPath())->usingFileName(Str::random(40).'.'.strtolower($file->guessExtension() ?: $file->getClientOriginalExtension()))
                ->usingName(Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 120, ''))->toMediaCollection('files');
        }
        if ($voice) {
            $message->addMedia($voice->getRealPath())->usingFileName(Str::random(40).'.'.strtolower($voice->guessExtension() ?: 'webm'))
                ->usingName(__('Voice note'))->withCustomProperties(['voice' => true])->toMediaCollection('files');
        }

        return $message;
    }

    /** A party reports a message to staff (FR-74). */
    public function report(User $user, OrderMessage $message, string $reason): void
    {
        $order = $message->order;
        $this->allowParty($user, $order);
        if ($message->system || $message->user_id === $user->id) {
            throw ValidationException::withMessages(['report' => __('You can only report the other side\'s messages.')]);
        }
        $message->update(['reported_at' => now(), 'reported_by' => $user->id, 'report_reason' => Str::limit(trim($reason) ?: 'No reason given', 500, '')]);
        $this->auditor->record('order.message_reported', $order, ['message' => $message->id]);
        Notification::send(self::resolvers(), new OrderUpdated($order, 'reported', forTeam: true));
    }

    /** Blocking stops new orders between the two (FR-74). The open order and its chat stay, for the record. */
    public function block(User $user, User $other, bool $block = true): void
    {
        if ($block) {
            DB::table('user_blocks')->insertOrIgnore(['blocker_id' => $user->id, 'blocked_id' => $other->id, 'created_at' => now()]);
        } else {
            DB::table('user_blocks')->where(['blocker_id' => $user->id, 'blocked_id' => $other->id])->delete();
        }
        $this->auditor->record($block ? 'user.blocked' : 'user.unblocked', $other);
    }

    public static function blocked(User $a, ?User $b): bool
    {
        return $b !== null && DB::table('user_blocks')->where(fn ($q) => $q->where(['blocker_id' => $a->id, 'blocked_id' => $b->id]))
            ->orWhere(fn ($q) => $q->where(['blocker_id' => $b->id, 'blocked_id' => $a->id]))->exists();
    }

    public function markRead(User $user, Order $order): void
    {
        $column = match ($order->role($user)) {
            'buyer' => 'buyer_read_at',
            'seller' => 'seller_read_at',
            default => null,
        };
        if ($column) {
            $order->forceFill([$column => now()])->saveQuietly();
        }
    }

    /** Phone numbers, emails and links in a message: shown to staff, not blocked (FR-74). @return list<string> */
    public static function contactFlags(string $text): array
    {
        return array_values(array_filter([
            preg_match('/[\w.+-]+@[\w-]+\.[\w.]+/', $text) ? 'email' : null,
            preg_match('/(\+?\d[\s-]?){9,}/', $text) ? 'phone' : null,
            preg_match('/(https?:\/\/|www\.)\S+/i', $text) ? 'link' : null,
        ]));
    }

    /** People who settle disputes and see reports. */
    public static function resolvers()
    {
        return User::permission(Permission::OrdersResolve->value)->whereNull('suspended_at')->get();
    }

    /**
     * Checks proposed terms against the offer and returns them as stored.
     *
     * @return array{quantity: float, price_minor: int, payment_method: string, handover: string, inspection_days: int, terms: ?string}
     */
    public function checkTerms(Listing $listing, array $terms, string $field = 'quantity'): array
    {
        $errors = [];
        $quantity = is_numeric($terms['quantity'] ?? null) ? round((float) $terms['quantity'], 3) : null;
        [$min, $max] = $listing->orderLimits();
        if ($quantity === null || $quantity <= 0) {
            $errors['quantity'] = __('Enter the quantity in ').$listing->price_unit.'.';
        } elseif ($quantity < $min - 0.0005) {
            $errors['quantity'] = __('The smallest order is ').$listing->quantityLabel($min).'.';
        } elseif ($max !== null && $quantity > $max + 0.0005) {
            $errors['quantity'] = __('The largest order is ').$listing->quantityLabel($max).'.';
        }

        $decimals = Listing::CURRENCIES[$listing->currency ?: setting('formats.currency')] ?? 2;
        $fixed = $listing->price_minor !== null && ! $listing->negotiable;
        $price = $fixed ? $listing->price_minor : (is_numeric($terms['price'] ?? null) ? (int) round((float) $terms['price'] * (10 ** $decimals)) : null);
        if ($price === null || $price <= 0 || $price > 10 ** 15) {
            $errors['price'] = __('Enter your price per ').$listing->price_unit.'.';
        }

        $method = (string) ($terms['payment_method'] ?? '');
        if (! in_array($method, $listing->payment_methods ?? [], true)) {
            $errors['payment_method'] = __('Choose one of the payment methods the seller accepts.');
        }
        $handover = (string) ($terms['handover'] ?? '');
        if (! in_array($handover, $listing->fulfilment ?? [], true)) {
            $errors['handover'] = __('Choose how it changes hands.');
        }
        $days = filter_var($terms['inspection_days'] ?? 0, FILTER_VALIDATE_INT);
        if ($days === false || $days < 0 || $days > self::MAX_INSPECTION_DAYS) {
            $errors['inspection_days'] = __('Allow 0 to ').self::MAX_INSPECTION_DAYS.__(' days to inspect.');
        }
        $text = trim((string) ($terms['terms'] ?? ''));
        if (mb_strlen($text) > 2000) {
            $errors['terms'] = __('Keep other conditions under 2,000 characters.');
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return ['quantity' => $quantity, 'price_minor' => $price, 'payment_method' => $method, 'handover' => $handover, 'inspection_days' => $days, 'terms' => $text ?: null];
    }

    /**
     * Erasure (docs/06-privacy.md): open orders are cancelled and their stock
     * returned. Orders, messages, files and ratings are kept for good as the
     * trail of each trade (D-30); each message keeps which side wrote it, and
     * the account's id goes when the account row goes (keys null on delete).
     */
    public function forgetParty(User $user): void
    {
        Order::involving($user)->whereIn('status', collect(OrderStatus::cases())->filter->open()->map->value->all())
            ->each(function (Order $order) {
                if (in_array($order->status, [OrderStatus::PendingConfirmation, OrderStatus::AwaitingPayment], true)) {
                    $this->release($order);
                    $order->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => now(), 'cancel_reason' => __('Account closed')]);
                    $this->system($order, __('One side closed their account, so the order was cancelled.'));
                    $this->tell($order, null, 'cancelled');
                } elseif ($order->status !== OrderStatus::Disputed) {
                    // Money may have moved: the team settles it rather than a silent cancel.
                    $order->update(['status' => OrderStatus::Disputed, 'disputed_at' => now(), 'dispute_reason' => __('One side closed their account after paying or being paid.')]);
                    $this->system($order, __('One side closed their account while the order was under way. Our team will settle it with the other side.'));
                    Notification::send(self::resolvers(), new OrderUpdated($order, 'disputed', forTeam: true));
                }
            });

        Reputation::forget($user);
    }

    /** Puts set-aside stock back on the offer when an agreed order is cancelled. */
    private function release(Order $order): void
    {
        if (! $order->agreed_at || ! $order->listing_id || $order->quantity === null) {
            return;
        }
        $listing = Listing::whereKey($order->listing_id)->lockForUpdate()->first();
        if ($listing && $listing->quantity !== null) {
            $listing->forceFill(['quantity' => round($listing->quantity + $order->quantity, 3)])->save();
        }
    }

    private function system(Order $order, string $body): OrderMessage
    {
        return $order->messages()->create(['user_id' => null, 'system' => true, 'body' => $body]);
    }

    /** Tells the other party (or both, for a step nobody took). */
    private function tell(Order $order, ?User $actor, string $event): void
    {
        $order->loadMissing('buyer', 'seller');
        foreach ([$order->buyer, $order->seller] as $party) {
            if ($party && $party->id !== $actor?->id && ! $party->trashed()) {
                $party->notify(new OrderUpdated($order, $event, actor: $actor));
            }
        }
    }

    private function allowParty(User $user, Order $order): void
    {
        $this->allow($order->involves($user) && $user->grant('orders.update') !== null);
    }

    private function allow(bool $ok): void
    {
        if (! $ok) {
            throw new AuthorizationException;
        }
    }

    /** @param list<OrderStatus> $statuses */
    private function expect(Order $order, array $statuses, string $message): void
    {
        if (! in_array($order->status, $statuses, true)) {
            throw ValidationException::withMessages(['status' => $message]);
        }
    }
}
