<?php

namespace App\Support\Exchange;

use App\Enums\OrderStatus;
use App\Enums\Permission;
use App\Models\Listing;
use App\Models\Order;
use App\Models\OrderMessage;
use App\Models\OrderProposal;
use App\Models\OrderRating;
use App\Models\User;
use App\Notifications\OrderUpdated;
use App\Support\Auditor;
use App\Support\PersonalData;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The exchange order flow (FR-73 to FR-76, docs/09-p2p-exchange.md step A):
 * start an order from an offer, propose and accept terms, hand over, confirm
 * receipt or dispute, rate. Every step writes a system message in the order
 * chat, is audited, and tells the other side. Payment is arranged between the
 * parties until protected payment (FR-85) exists, so an agreed order goes
 * straight to Awaiting delivery.
 *
 * Terms (`$terms`): quantity, price (major units, e.g. 2850.5), payment_method,
 * handover, inspection_days, terms (free text).
 */
class Orders
{
    public const MAX_INSPECTION_DAYS = 30;

    public function __construct(private Auditor $auditor) {}

    public function start(User $buyer, Listing $listing, array $terms, ?string $note = null): Order
    {
        $this->allow($buyer->can('orders.create'));
        if ($listing->owner_id === $buyer->id) {
            throw ValidationException::withMessages(['quantity' => 'This is your own offer.']);
        }
        if (! $listing->takesOrders()) {
            throw ValidationException::withMessages(['quantity' => 'This offer is not taking orders right now.']);
        }
        if (self::blocked($buyer, $listing->owner)) {
            throw ValidationException::withMessages(['quantity' => 'You cannot order from this seller.']);
        }
        $key = 'orders.start:'.$buyer->id;
        if (RateLimiter::tooManyAttempts($key, 10)) {
            throw ValidationException::withMessages(['quantity' => 'You have started many orders in the last hour. Try again later.']);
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
            $this->system($order, "{$buyer->name} placed the order and proposed ".$proposal->summary($order).'.');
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
        $this->expect($order, [OrderStatus::PendingConfirmation], 'Terms can only change before both sides agree.');
        $listing = $order->listing ?? throw ValidationException::withMessages(['quantity' => 'The offer is no longer available.']);
        $clean = $this->checkTerms($listing, $terms, 'quantity');

        return DB::transaction(function () use ($user, $order, $clean) {
            $proposal = $order->proposals()->create($clean + ['user_id' => $user->id]);
            $this->system($order, "{$user->name} proposed ".$proposal->summary($order).'.');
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
            $this->expect($order, [OrderStatus::PendingConfirmation], 'This order is no longer waiting for agreement.');
            $proposal = $order->proposals()->reorder('id', 'desc')->first();
            if (! $proposal || $proposal->id !== $proposalId) {
                throw ValidationException::withMessages(['accept' => 'The terms changed while you were reading. Check the latest proposal.']);
            }
            if ($proposal->user_id === $user->id) {
                throw ValidationException::withMessages(['accept' => 'Wait for the other side to accept your proposal.']);
            }

            $listing = $order->listing_id ? Listing::whereKey($order->listing_id)->lockForUpdate()->first() : null;
            if ($listing && $listing->quantity !== null) {
                if ($proposal->quantity > $listing->quantity + 0.0005) {
                    throw ValidationException::withMessages(['accept' => 'Only '.$listing->quantityLabel($listing->quantity).' is left. Propose a smaller quantity.']);
                }
                $listing->forceFill(['quantity' => round($listing->quantity - $proposal->quantity, 3)])->save();
            }

            $proposal->update(['accepted_at' => now()]);
            $order->update([
                'status' => OrderStatus::AwaitingDelivery,
                'quantity' => $proposal->quantity,
                'price_minor' => $proposal->price_minor,
                'total_minor' => $proposal->totalMinor(),
                'payment_method' => $proposal->payment_method,
                'handover' => $proposal->handover,
                'inspection_days' => $proposal->inspection_days,
                'terms' => $proposal->terms,
                'agreed_at' => now(),
            ]);
            $this->system($order, "{$user->name} accepted. Terms agreed: ".$proposal->summary($order)
                .". Reference {$order->reference}. Pay by {$order->paymentMethodName()} as agreed between you: ".config('app.name').' does not hold or confirm payments yet.');
            $this->auditor->record('order.agreed', $order, ['reference' => $order->reference, 'total_minor' => $order->total_minor, 'currency' => $order->currency]);
            $this->tell($order, $user, 'agreed');

            return $order;
        });
    }

    public function cancel(User $user, Order $order, ?string $reason): Order
    {
        $this->allowParty($user, $order);
        $this->expect($order, [OrderStatus::PendingConfirmation, OrderStatus::AwaitingDelivery], 'This order can no longer be cancelled here. Open a dispute instead.');
        if ($order->status === OrderStatus::AwaitingDelivery && blank($reason)) {
            throw ValidationException::withMessages(['reason' => 'Say why you are cancelling an agreed order.']);
        }

        return DB::transaction(function () use ($user, $order, $reason) {
            $this->release($order);
            $order->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => now(), 'cancelled_by' => $user->id, 'cancel_reason' => $reason ? Str::limit(trim($reason), 500, '') : null]);
            $this->system($order, "{$user->name} cancelled the order.".($reason ? ' Reason: '.trim($reason) : ''));
            $this->auditor->record('order.cancelled', $order, ['reason' => $reason]);
            $this->tell($order, $user, 'cancelled');

            return $order;
        });
    }

    /** FR-75: the seller has handed over or done the work. The inspection window starts. */
    public function fulfil(User $seller, Order $order, ?string $note, array $files = []): Order
    {
        $this->allow($order->seller_id === $seller->id && $seller->grant('orders.update') !== null);
        $this->expect($order, [OrderStatus::AwaitingDelivery], 'The order is not waiting for delivery.');

        return DB::transaction(function () use ($seller, $order, $note, $files) {
            $order->update(['status' => OrderStatus::UnderInspection, 'fulfilled_at' => now(), 'inspection_ends_at' => now()->addDays($order->inspection_days)]);
            $window = $order->inspection_days > 0 ? " The buyer has until {$order->inspection_ends_at->apxDate()} to inspect and confirm, or to open a dispute." : ' The buyer can now confirm receipt or open a dispute.';
            $this->system($order, "{$seller->name} marked the order as handed over ({$order->handoverName($order->handover)}).".$window);
            if (filled($note) || $files) {
                $this->write($seller, $order, $note ?: 'Handover documents.', $files);
            }
            $this->auditor->record('order.fulfilled', $order);
            $this->tell($order, $seller, 'fulfilled');

            return $order;
        });
    }

    public function confirmReceipt(User $buyer, Order $order): Order
    {
        $this->allow($order->buyer_id === $buyer->id && $buyer->grant('orders.update') !== null);
        $this->expect($order, [OrderStatus::AwaitingDelivery, OrderStatus::UnderInspection], 'The order is not waiting for you to confirm receipt.');

        return DB::transaction(function () use ($buyer, $order) {
            $order->update(['status' => OrderStatus::Completed, 'completed_at' => now(), 'fulfilled_at' => $order->fulfilled_at ?? now()]);
            $this->system($order, "{$buyer->name} confirmed receipt. The order is complete. You can now rate each other.");
            $this->auditor->record('order.completed', $order, ['by' => 'buyer']);
            $this->tell($order, $buyer, 'completed');

            return $order;
        });
    }

    /** FR-75: completes orders whose inspection window ended without a dispute. @return int how many */
    public function completeInspected(): int
    {
        $count = 0;
        Order::where('status', OrderStatus::UnderInspection)->where('inspection_ends_at', '<=', now())->each(function (Order $order) use (&$count) {
            DB::transaction(function () use ($order) {
                $order->update(['status' => OrderStatus::Completed, 'completed_at' => now()]);
                $this->system($order, 'The inspection window ended without a dispute, so the order is complete. You can now rate each other.');
                $this->auditor->record('order.completed', $order, ['by' => 'inspection_window'], system: true);
                $this->tell($order, null, 'completed');
            });
            $count++;
        });

        return $count;
    }

    public function dispute(User $user, Order $order, string $reason): Order
    {
        $this->allowParty($user, $order);
        $this->expect($order, [OrderStatus::AwaitingDelivery, OrderStatus::UnderInspection], 'Only an agreed order that is not finished can be disputed.');
        if (mb_strlen(trim($reason)) < 20) {
            throw ValidationException::withMessages(['reason' => 'Describe the problem in at least 20 characters.']);
        }

        return DB::transaction(function () use ($user, $order, $reason) {
            $order->update(['status' => OrderStatus::Disputed, 'disputed_at' => now(), 'disputed_by' => $user->id, 'dispute_reason' => trim($reason)]);
            $this->system($order, "{$user->name} opened a dispute: ".trim($reason).' Our team will look at the order and its chat, and may ask both of you for evidence here.');
            $this->auditor->record('order.disputed', $order, ['reason' => trim($reason)]);
            $this->tell($order, $user, 'disputed');
            Notification::send(self::resolvers(), new OrderUpdated($order, 'disputed', forTeam: true));

            return $order;
        });
    }

    /** Staff settle a dispute (FR-72, kept simple until payments exist): completed, or cancelled. */
    public function resolve(User $staff, Order $order, string $outcome, string $note): Order
    {
        $this->allow($staff->can(Permission::OrdersResolve->value) && ! $order->involves($staff));
        $this->expect($order, [OrderStatus::Disputed], 'The order is not in dispute.');
        if (! in_array($outcome, ['completed', 'cancelled'], true) || mb_strlen(trim($note)) < 10) {
            throw ValidationException::withMessages(['resolution' => 'Choose an outcome and explain it in at least 10 characters.']);
        }

        return DB::transaction(function () use ($staff, $order, $outcome, $note) {
            $order->update([
                'status' => $outcome === 'completed' ? OrderStatus::Completed : OrderStatus::Cancelled,
                $outcome === 'completed' ? 'completed_at' : 'cancelled_at' => now(),
                'resolution' => trim($note), 'resolved_by' => $staff->id, 'resolved_at' => now(),
            ]);
            $this->system($order, config('app.name').' settled the dispute: the order is '.($outcome === 'completed' ? 'complete' : 'cancelled').'. '.trim($note));
            $this->auditor->record('order.resolved', $order, ['outcome' => $outcome, 'note' => trim($note)]);
            $this->tell($order, $staff, 'resolved');

            return $order;
        });
    }

    /** FR-76: one rating each, after completion. */
    public function rate(User $user, Order $order, int $stars, ?string $comment): OrderRating
    {
        $this->allowParty($user, $order);
        $this->expect($order, [OrderStatus::Completed], 'Rate the order once it is complete.');
        if ($stars < 1 || $stars > 5) {
            throw ValidationException::withMessages(['stars' => 'Choose 1 to 5 stars.']);
        }
        if ($order->ratings()->where('rater_id', $user->id)->exists()) {
            throw ValidationException::withMessages(['stars' => 'You have already rated this order.']);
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
    public function post(User $user, Order $order, ?string $body, array $files = []): OrderMessage
    {
        $this->allow(($order->involves($user) && $user->grant('orders.update') !== null) || $user->can(Permission::OrdersResolve->value));
        $body = trim((string) $body);
        if ($body === '' && ! $files) {
            throw ValidationException::withMessages(['body' => 'Write a message or attach a file.']);
        }
        $key = 'orders.post:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 30)) {
            throw ValidationException::withMessages(['body' => 'You are sending messages very fast. Wait a minute.']);
        }
        RateLimiter::hit($key, 60);

        $previous = $order->messages()->where('user_id', $user->id)->reorder('id', 'desc')->value('created_at');
        $message = $this->write($user, $order, $body, $files);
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
    private function write(User $user, Order $order, string $body, array $files = []): OrderMessage
    {
        $body = trim($body);
        $message = $order->messages()->create(['user_id' => $user->id, 'body' => Str::limit($body, 4000, ''), 'flags' => self::contactFlags($body) ?: null]);
        foreach ($files as $file) {
            $message->addMedia($file->getRealPath())->usingFileName(Str::random(40).'.'.strtolower($file->guessExtension() ?: $file->getClientOriginalExtension()))
                ->usingName(Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 120, ''))->toMediaCollection('files');
        }

        return $message;
    }

    /** A party reports a message to staff (FR-74). */
    public function report(User $user, OrderMessage $message, string $reason): void
    {
        $order = $message->order;
        $this->allowParty($user, $order);
        if ($message->system || $message->user_id === $user->id) {
            throw ValidationException::withMessages(['report' => 'You can only report the other side\'s messages.']);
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
            $errors['quantity'] = 'Enter the quantity in '.$listing->price_unit.'.';
        } elseif ($quantity < $min - 0.0005) {
            $errors['quantity'] = 'The smallest order is '.$listing->quantityLabel($min).'.';
        } elseif ($max !== null && $quantity > $max + 0.0005) {
            $errors['quantity'] = 'The largest order is '.$listing->quantityLabel($max).'.';
        }

        $decimals = Listing::CURRENCIES[$listing->currency ?: setting('formats.currency')] ?? 2;
        $fixed = $listing->price_minor !== null && ! $listing->negotiable;
        $price = $fixed ? $listing->price_minor : (is_numeric($terms['price'] ?? null) ? (int) round((float) $terms['price'] * (10 ** $decimals)) : null);
        if ($price === null || $price <= 0 || $price > 10 ** 15) {
            $errors['price'] = 'Enter your price per '.$listing->price_unit.'.';
        }

        $method = (string) ($terms['payment_method'] ?? '');
        if (! in_array($method, $listing->payment_methods ?? [], true)) {
            $errors['payment_method'] = 'Choose one of the payment methods the seller accepts.';
        }
        $handover = (string) ($terms['handover'] ?? '');
        if (! in_array($handover, $listing->fulfilment ?? [], true)) {
            $errors['handover'] = 'Choose how it changes hands.';
        }
        $days = filter_var($terms['inspection_days'] ?? 0, FILTER_VALIDATE_INT);
        if ($days === false || $days < 0 || $days > self::MAX_INSPECTION_DAYS) {
            $errors['inspection_days'] = 'Allow 0 to '.self::MAX_INSPECTION_DAYS.' days to inspect.';
        }
        $text = trim((string) ($terms['terms'] ?? ''));
        if (mb_strlen($text) > 2000) {
            $errors['terms'] = 'Keep other conditions under 2,000 characters.';
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return ['quantity' => $quantity, 'price_minor' => $price, 'payment_method' => $method, 'handover' => $handover, 'inspection_days' => $days, 'terms' => $text ?: null];
    }

    /**
     * Erasure (docs/06-privacy.md): the other side keeps the order and its
     * terms, but not the erased person's words or files. Open orders are
     * cancelled. Ids go when the account row goes (the keys null on delete).
     */
    public function forgetParty(User $user): void
    {
        Order::involving($user)->whereIn('status', collect(OrderStatus::cases())->filter->open()->map->value->all())
            ->each(function (Order $order) {
                $this->release($order);
                $order->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => now(), 'cancel_reason' => 'Account closed']);
                $this->system($order, 'One side closed their account, so the order was cancelled.');
                $this->tell($order, null, 'cancelled');
            });

        OrderMessage::where('user_id', $user->id)->with('media')->each(function (OrderMessage $m) {
            $m->media->each->delete();
            $m->update(['body' => PersonalData::REMOVED_DETAILS, 'flags' => null]);
        });
        OrderRating::where('rater_id', $user->id)->update(['comment' => null]);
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
