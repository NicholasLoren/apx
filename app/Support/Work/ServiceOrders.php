<?php

namespace App\Support\Work;

use App\Enums\ConsultationStatus;
use App\Enums\Permission;
use App\Enums\Scope;
use App\Enums\ServiceOrderStatus as S;
use App\Models\Consultation;
use App\Models\Profile;
use App\Models\ProviderService;
use App\Models\Review;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderEvent;
use App\Models\ServicePackage;
use App\Models\User;
use App\Notifications\ServiceOrderUpdated;
use App\Support\Auditor;
use App\Support\Finance\Commission;
use App\Support\Finance\Payouts;
use App\Support\Finance\Settlement;
use App\Support\Identity\Kyc;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Service orders (FR-62, FR-70, FR-71). Every step is checked here, so the
 * screens only call these methods. "Team" means someone with the all grant
 * on service orders; parties are the client and whoever delivers.
 */
class ServiceOrders
{
    public function __construct(private Auditor $auditor, private Commission $commission, private Settlement $settlement) {}

    /** A client asks for a package (FR-12): submitted straight to the team. */
    public function orderPackage(User $client, ServicePackage $package, string $requirements): ServiceOrder
    {
        $this->allow($client->can('service-orders.create'));

        return $this->open($client, [
            'type' => 'package', 'title' => Str::limit($package->service->name.': '.$package->title, 160, ''),
            'requirements' => $this->text($requirements, 'requirements', 10000, 20), 'service_package_id' => $package->id,
        ], __(':name ordered the package (:price_label). The team confirms the price when accepting it.', ['name' => $client->name, 'price_label' => $package->priceLabel()]));
    }

    /** A client describes custom work for the team to quote. */
    public function orderCustom(User $client, string $title, string $requirements): ServiceOrder
    {
        $this->allow($client->can('service-orders.create'));

        return $this->open($client, [
            'type' => 'custom', 'title' => $this->text($title, 'title', 160, 5), 'requirements' => $this->text($requirements, 'requirements', 10000, 20),
        ], __(':name asked for custom work.', ['name' => $client->name]));
    }

    /** FR-13: a client orders a provider's live service; it goes to the provider to accept. */
    public function orderProviderService(User $client, ProviderService $service, string $requirements): ServiceOrder
    {
        $this->allow($client->can('service-orders.create'));
        if (! $service->isPublic()) {
            throw ValidationException::withMessages(['requirements' => __('This service is not available right now.')]);
        }
        if ($service->profile->user_id === $client->id) {
            throw ValidationException::withMessages(['requirements' => __('You cannot order your own service.')]);
        }

        return $this->open($client, [
            'type' => 'expert-hire', 'title' => Str::limit($service->title, 160, ''), 'requirements' => $this->text($requirements, 'requirements', 10000, 20),
            'profile_id' => $service->profile_id, 'assignee_id' => $service->profile->user_id, 'provider_service_id' => $service->id,
            'price_minor' => $service->price_minor, 'currency' => $service->price_minor !== null ? $service->currency : null,
        ], __(':name ordered :title from :name2.', ['name' => $client->name, 'title' => $service->title, 'name2' => $service->profile->name]));
    }

    /** FR-53: a signed-in client hires a professional or company from their profile; it goes to them to accept. */
    public function hire(User $client, Profile $profile, string $title, string $requirements): ServiceOrder
    {
        $this->allow($client->can('service-orders.create'));
        if (! $profile->isPublic() || ! $profile->takesWork()) {
            throw ValidationException::withMessages(['body' => __('This profile is not taking work right now. Ask a question instead.')]);
        }
        if ($profile->user_id === $client->id) {
            throw ValidationException::withMessages(['body' => __('You cannot hire yourself.')]);
        }

        return $this->open($client, [
            'type' => 'expert-hire', 'title' => $this->text($title, 'title', 160, 5), 'requirements' => $this->text($requirements, 'body'),
            'profile_id' => $profile->id, 'assignee_id' => $profile->user_id,
        ], __(':name asked to hire :name2.', ['name' => $client->name, 'name2' => $profile->name]));
    }

    /** FR-62: staff turn a qualified or booked consultation into an order for its client. */
    public function convert(User $staff, Consultation $consultation, array $data): ServiceOrder
    {
        $this->allowTeam($staff);
        if (! in_array($consultation->status, [ConsultationStatus::Qualified, ConsultationStatus::Booked, ConsultationStatus::Completed], true)) {
            throw ValidationException::withMessages(['convert' => __('Qualify the consultation before turning it into an order.')]);
        }
        if ($consultation->service_order_id) {
            throw ValidationException::withMessages(['convert' => __('This consultation already has an order.')]);
        }
        $client = $consultation->user ?? User::where('email', $consultation->email)->first();
        if (! $client) {
            throw ValidationException::withMessages(['convert' => __('The client needs an account with :email first. Ask them to sign up, then convert again.', ['email' => $consultation->email])]);
        }
        if (! array_key_exists($data['type'] ?? '', ServiceOrder::TYPES)) {
            throw ValidationException::withMessages(['type' => __('Choose the kind of order.')]);
        }

        return DB::transaction(function () use ($staff, $consultation, $client, $data) {
            $order = ServiceOrder::create([
                'type' => $data['type'], 'status' => S::InReview, 'title' => $this->text($data['title'] ?? '', 'title', 160, 5),
                'requirements' => $this->text($data['requirements'] ?? '', 'requirements'),
                'client_id' => $client->id, 'consultation_id' => $consultation->id, 'submitted_at' => now(),
            ]);
            $consultation->forceFill(['service_order_id' => $order->id])->save();
            $this->step($order, $staff, __(':name opened this order from consultation #:id.', ['name' => $staff->name, 'id' => $consultation->id]));
            $this->auditor->record('service_order.converted', $order, ['consultation' => $consultation->id]);
            $this->tell($order, $staff, 'opened');

            return $order;
        });
    }

    /** The team takes a submitted order into review, and may assign it. */
    public function assign(User $staff, ServiceOrder $order, ?User $assignee): ServiceOrder
    {
        $this->allowTeam($staff);
        $this->expect($order, [S::Submitted, S::InReview, S::Active, S::InRevision], __('This order can no longer be reassigned.'));
        if ($assignee && $assignee->grant('service-orders.update') === null) {
            throw ValidationException::withMessages(['assignee' => __('That person cannot work on service orders.')]);
        }
        if ($assignee && $assignee->id === $order->client_id) {
            throw ValidationException::withMessages(['assignee' => __('The client cannot deliver their own order.')]);
        }

        return DB::transaction(function () use ($staff, $order, $assignee) {
            $order->update(['assignee_id' => $assignee?->id, 'status' => $order->status === S::Submitted ? S::InReview : $order->status]);
            $this->step($order, $staff, $assignee ? __(':name assigned the order to :name2.', ['name' => $staff->name, 'name2' => $assignee->name]) : __(':name took the order into review.', ['name' => $staff->name]));
            $this->auditor->record('service_order.assigned', $order, ['assignee' => $assignee?->id]);
            if ($assignee && $assignee->id !== $staff->id) {
                $assignee->notify(new ServiceOrderUpdated($order, 'assigned', $staff));
            }

            return $order;
        });
    }

    /** Whoever delivers (or the team) agrees the price and date; work starts. */
    public function accept(User $user, ServiceOrder $order, ?int $priceMinor, ?string $currency, ?string $dueOn): ServiceOrder
    {
        $this->allowWorker($user, $order);
        $this->expect($order, [S::Submitted, S::InReview], __('This order is not waiting to be accepted.'));
        $due = filled($dueOn) ? Carbon::parse($dueOn) : null;
        if ($due && $due->isBefore(today())) {
            throw ValidationException::withMessages(['dueOn' => __('Choose a date from today on.')]);
        }
        if ($priceMinor !== null && $priceMinor <= 0) {
            throw ValidationException::withMessages(['price' => __('Enter a price above zero, or leave it empty to quote later.')]);
        }
        if (! $this->isTeam($user)) {
            Kyc::ensureVerified($user, 'price', __('take paid work')); // FR-112
        }

        return DB::transaction(function () use ($user, $order, $priceMinor, $currency, $due) {
            $order->update([
                'status' => S::Active, 'started_at' => now(), 'due_on' => $due?->toDateString(),
                'assignee_id' => $order->assignee_id ?? $user->id,
                'price_minor' => $priceMinor ?? $order->price_minor, 'currency' => ($priceMinor ?? $order->price_minor) !== null ? ($currency ?: $order->currency ?: 'USD') : null,
            ]);
            $terms = collect([$order->priceLabel(), $due ? 'due '.$due->apxDate() : null])->filter()->join(', ');
            $this->step($order, $user, __(':name accepted the order and started work', ['name' => $user->name]).($terms ? " ({$terms})" : '').'.');
            $this->commission->fix($order, $order->price_minor); // FR-83: a provider's work, at the rule in force now
            $this->auditor->record('service_order.accepted', $order, ['price_minor' => $order->price_minor, 'due_on' => $order->due_on?->toDateString()]);
            $this->tell($order, $user, 'accepted');

            return $order;
        });
    }

    /** @param list<UploadedFile> $files */
    public function deliver(User $user, ServiceOrder $order, string $note, array $files): ServiceOrder
    {
        $this->allowWorker($user, $order);
        $this->expect($order, [S::Active, S::InRevision], __('This order is not in progress.'));
        if (! $files && mb_strlen(trim($note)) < 10) {
            throw ValidationException::withMessages(['note' => __('Attach the work, or describe what you delivered in at least 10 characters.')]);
        }

        return DB::transaction(function () use ($user, $order, $note, $files) {
            $round = $order->revisions + 1;
            $order->update(['status' => S::Delivered, 'delivered_at' => now()]);
            $this->event($order, $user, 'delivery', trim($note) ?: "Delivery {$round}.", $files);
            $this->auditor->record('service_order.delivered', $order, ['round' => $round, 'files' => count($files)]);
            $this->tell($order, $user, 'delivered');

            return $order;
        });
    }

    public function requestRevision(User $client, ServiceOrder $order, string $comments): ServiceOrder
    {
        $this->allowClient($client, $order);
        $this->expect($order, [S::Delivered], __('There is no delivery to review.'));

        return DB::transaction(function () use ($client, $order, $comments) {
            $order->update(['status' => S::InRevision, 'revisions' => $order->revisions + 1]);
            $this->event($order, $client, 'revision', $this->text($comments, 'comments', 4000, 10));
            $this->auditor->record('service_order.revision', $order, ['revisions' => $order->revisions]);
            $this->tell($order, $client, 'revision');

            return $order;
        });
    }

    /** FR-71: approval needs a rating and feedback; public use needs consent. */
    public function approve(User $client, ServiceOrder $order, int $rating, string $feedback, bool $publicConsent): ServiceOrder
    {
        $this->allowClient($client, $order);
        $this->expect($order, [S::Delivered], __('There is no delivery to approve.'));
        if ($rating < 1 || $rating > 5) {
            throw ValidationException::withMessages(['rating' => __('Choose a rating from 1 to 5 stars.')]);
        }
        $feedback = $this->text($feedback, 'feedback', 2000, 10);

        return DB::transaction(function () use ($client, $order, $rating, $feedback, $publicConsent) {
            $order->update(['status' => S::Approved, 'approved_at' => now()]);
            $order->review()->create(['user_id' => $client->id, 'profile_id' => $order->profile_id, 'rating' => $rating, 'body' => $feedback, 'public_consent' => $publicConsent]);
            $this->step($order, $client, __(':name approved the work and left a :rating-star review.', ['name' => $client->name, 'rating' => $rating]));
            $this->auditor->record('service_order.approved', $order, ['rating' => $rating, 'public_consent' => $publicConsent]);
            $this->settlement->completed($order);
            $this->tell($order, $client, 'approved');

            return $order;
        });
    }

    /** Approved work is closed by whoever delivered it or the team, once anything left (an invoice) is settled. */
    public function close(User $user, ServiceOrder $order): ServiceOrder
    {
        $this->allowWorker($user, $order);
        $this->expect($order, [S::Approved], __('Only approved orders can be closed.'));
        $this->notDisputed($order);

        return DB::transaction(function () use ($user, $order) {
            $order->update(['status' => S::Closed, 'closed_at' => now()]);
            $this->step($order, $user, __(':name closed the order.', ['name' => $user->name]));
            $this->auditor->record('service_order.closed', $order);
            $this->tell($order, $user, 'closed');

            return $order;
        });
    }

    /**
     * The client cancels before work starts; whoever was asked can decline
     * then too; the team can cancel any order not yet approved, with a reason.
     */
    public function cancel(User $user, ServiceOrder $order, ?string $reason): ServiceOrder
    {
        $team = $this->isTeam($user);
        $client = $order->client_id === $user->id && $user->grant('service-orders.update') !== null;
        $worker = $order->assignee_id === $user->id && $user->grant('service-orders.update') !== null;
        $this->allow($team || $client || $worker);
        $allowed = $team ? [S::Draft, S::Submitted, S::InReview, S::Active, S::Delivered, S::InRevision] : [S::Draft, S::Submitted, S::InReview];
        $this->expect($order, $allowed, $team ? __('Approved and closed orders cannot be cancelled.') : __('Work has started: ask the team to cancel it.'));
        $reason = trim((string) $reason);
        if (($team || $worker) && ! $client && mb_strlen($reason) < 10) {
            throw ValidationException::withMessages(['reason' => __('Tell the client why, in at least 10 characters.')]);
        }

        return DB::transaction(function () use ($user, $order, $reason, $client) {
            $order->update(['status' => S::Cancelled, 'cancelled_at' => now(), 'cancel_reason' => $reason ?: null]);
            $this->step($order, $user, ($client ? __(':name cancelled the order.', ['name' => $user->name]) : __(':name declined or cancelled the order.', ['name' => $user->name])).($reason ? __(' Reason: :reason', ['reason' => $reason]) : ''));
            $this->auditor->record('service_order.cancelled', $order, ['reason' => $reason ?: null]);
            $this->tell($order, $user, 'cancelled');

            return $order;
        });
    }

    /** @param list<UploadedFile> $files */
    public function post(User $user, ServiceOrder $order, string $body, array $files = []): ServiceOrderEvent
    {
        $this->allow(($order->involves($user) && $user->grant('service-orders.update') !== null) || $this->isTeam($user));
        if (! $order->status->open()) {
            throw ValidationException::withMessages(['body' => __('This order is finished. Start a new one, or contact us.')]);
        }
        if (! $files && mb_strlen(trim($body)) < 1) {
            throw ValidationException::withMessages(['body' => __('Write a message or attach a file.')]);
        }
        $event = $this->event($order, $user, 'message', trim($body) ?: 'Files.', $files);
        $this->tell($order, $user, 'message');

        return $event;
    }

    /**
     * FR-72: the client or whoever delivers disputes an order that has started,
     * with a reason and files. While it is open the order cannot be closed
     * (and, once payments exist, nothing is paid out).
     *
     * @param  list<UploadedFile>  $files
     */
    public function dispute(User $user, ServiceOrder $order, string $reason, array $files = []): ServiceOrder
    {
        $this->allow($order->involves($user) && $user->grant('service-orders.update') !== null);
        $this->expect($order, [S::Active, S::Delivered, S::InRevision, S::Approved, S::Closed], __('An order can be disputed once work has started.'));
        if ($order->disputed_at) {
            throw ValidationException::withMessages(['disputeReason' => $order->disputeOpen() ? __('This order is disputed already.') : __('This order had a dispute, and it was settled. Contact us if something new happened.')]);
        }
        $reason = $this->text($reason, 'disputeReason', 4000, 20);

        return DB::transaction(function () use ($user, $order, $reason, $files) {
            $order->update(['disputed_at' => now(), 'disputed_by' => $user->id, 'dispute_reason' => $reason]);
            $this->event($order, $user, 'dispute', "{$user->name} opened a dispute: {$reason}", $files);
            $this->auditor->record('service_order.disputed', $order, ['reason' => $reason]);
            $this->tell($order, $user, 'disputed');
            foreach (Consultation::team() as $member) {
                if (! $order->involves($member) && $member->can(Permission::OrdersResolve->value)) {
                    $member->notify(new ServiceOrderUpdated($order, 'disputed', $user, forTeam: true));
                }
            }

            return $order;
        });
    }

    /** FR-72: staff who are not a party settle it: refund, part refund or none, with the decision sent to both sides. */
    public function settleDispute(User $staff, ServiceOrder $order, string $outcome, ?int $refundMinor, string $decision): ServiceOrder
    {
        $this->allow($staff->can(Permission::OrdersResolve->value) && ! $order->involves($staff));
        if (! $order->disputeOpen()) {
            throw ValidationException::withMessages(['outcome' => __('There is no open dispute on this order.')]);
        }
        if (! array_key_exists($outcome, ServiceOrder::DISPUTE_OUTCOMES)) {
            throw ValidationException::withMessages(['outcome' => __('Choose the outcome.')]);
        }
        if ($outcome === 'part-refund' && (! $refundMinor || ($order->price_minor && $refundMinor >= $order->price_minor))) {
            throw ValidationException::withMessages(['refund' => __('Enter the part refunded, less than the order price.')]);
        }
        $decision = $this->text($decision, 'decision', 4000, 20);
        $refund = match ($outcome) {
            'refund' => $order->price_minor, 'part-refund' => $refundMinor, default => null
        };

        return DB::transaction(function () use ($staff, $order, $outcome, $refund, $decision) {
            $order->update(['dispute_outcome' => $outcome, 'dispute_refund_minor' => $refund, 'dispute_decision' => $decision, 'dispute_settled_at' => now(), 'dispute_settled_by' => $staff->id]);
            $this->event($order, $staff, 'dispute', __('Dispute settled: :outcome.', ['outcome' => __(ServiceOrder::DISPUTE_OUTCOMES[$outcome])]).' '.$decision);
            $this->auditor->record('service_order.dispute_settled', $order, ['outcome' => $outcome, 'refund_minor' => $refund, 'currency' => $order->currency]);
            match ($outcome) { // FR-83, FR-84: commission and the provider's payout follow the refund
                'refund' => $this->settlement->undone($order, 'refunded'),
                'part-refund' => app(Payouts::class)->reduceFor($order, (int) $refund),
                default => null,
            };
            $this->tell($order, $staff, 'settled');

            return $order;
        });
    }

    private function notDisputed(ServiceOrder $order): void
    {
        if ($order->disputeOpen()) {
            throw ValidationException::withMessages(['status' => __('This order is disputed. It can be closed once the dispute is settled.')]);
        }
    }

    public function isTeam(User $user): bool
    {
        return $user->grant('service-orders.update') === Scope::All;
    }

    public function canSee(User $user, ServiceOrder $order): bool
    {
        $grant = $user->grant('service-orders.view');

        return $grant === Scope::All || ($grant === Scope::Own && $order->involves($user));
    }

    /** People the team can assign: anyone who can work on service orders, staff first. */
    public static function workers()
    {
        return User::permission(['service-orders.update', 'service-orders.update.own'])->whereNull('suspended_at')->orderBy('name')->get(['id', 'name']);
    }

    /** Erasing an account: open orders it asked for are cancelled; delivered work stays for the other side. */
    public function forgetParty(User $user): void
    {
        ServiceOrder::where('client_id', $user->id)->whereIn('status', [S::Draft->value, S::Submitted->value, S::InReview->value])->each(function (ServiceOrder $o) {
            $o->update(['status' => S::Cancelled, 'cancelled_at' => now(), 'cancel_reason' => __('The client deleted their account.')]);
        });
        ServiceOrder::where('assignee_id', $user->id)->whereIn('status', [S::Submitted->value, S::InReview->value, S::Active->value, S::InRevision->value])
            ->update(['assignee_id' => null, 'status' => S::InReview->value]);
    }

    private function open(User $client, array $attrs, string $line): ServiceOrder
    {
        return DB::transaction(function () use ($client, $attrs, $line) {
            $order = ServiceOrder::create($attrs + ['client_id' => $client->id, 'status' => S::Submitted, 'submitted_at' => now()]);
            $this->step($order, $client, $line);
            $this->auditor->record('service_order.submitted', $order, ['type' => $order->type]);
            $this->tell($order, $client, 'submitted');
            if (! $order->assignee_id) {
                foreach (Consultation::team() as $member) {
                    if ($member->id !== $client->id && $member->grant('service-orders.update') === Scope::All) {
                        $member->notify(new ServiceOrderUpdated($order, 'submitted', $client, forTeam: true));
                    }
                }
            }

            return $order;
        });
    }

    private function step(ServiceOrder $order, ?User $user, string $body): ServiceOrderEvent
    {
        return $this->event($order, $user, 'step', $body);
    }

    /** @param list<UploadedFile> $files */
    private function event(ServiceOrder $order, ?User $user, string $kind, string $body, array $files = []): ServiceOrderEvent
    {
        $event = $order->events()->create(['user_id' => $user?->id, 'kind' => $kind, 'body' => Str::limit($body, 4000, '')]);
        foreach ($files as $file) {
            $event->addMedia($file->getRealPath())->usingFileName(Str::random(40).'.'.strtolower($file->guessExtension() ?: $file->getClientOriginalExtension()))
                ->usingName(Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 120, ''))->toMediaCollection('files');
        }
        $order->touch();

        return $event;
    }

    /** Tells the client and whoever delivers, except the one who acted. */
    private function tell(ServiceOrder $order, ?User $actor, string $event): void
    {
        $order->loadMissing('client', 'assignee');
        foreach (collect([$order->client, $order->assignee])->filter()->unique('id') as $party) {
            if ($party->id !== $actor?->id && ! $party->trashed()) {
                $party->notify(new ServiceOrderUpdated($order, $event, $actor));
            }
        }
    }

    private function text(string $value, string $field, int $max = 10000, int $min = 0): string
    {
        $value = trim($value);
        if (mb_strlen($value) < $min) {
            throw ValidationException::withMessages([$field => __('Write at least :min characters.', ['min' => $min])]);
        }
        if (mb_strlen($value) > $max) {
            throw ValidationException::withMessages([$field => __('Keep it under :max characters.', ['max' => $max])]);
        }

        return $value;
    }

    private function allowTeam(User $user): void
    {
        $this->allow($this->isTeam($user));
    }

    private function allowClient(User $user, ServiceOrder $order): void
    {
        $this->allow($order->client_id === $user->id && $user->grant('service-orders.update') !== null);
    }

    /** Whoever delivers, or the team. */
    private function allowWorker(User $user, ServiceOrder $order): void
    {
        $this->allow($this->isTeam($user) || ($order->assignee_id === $user->id && $user->grant('service-orders.update') !== null));
    }

    private function allow(bool $ok): void
    {
        if (! $ok) {
            throw new AuthorizationException;
        }
    }

    /** @param list<S> $statuses */
    private function expect(ServiceOrder $order, array $statuses, string $message): void
    {
        if (! in_array($order->status, $statuses, true)) {
            throw ValidationException::withMessages(['status' => $message]);
        }
    }
}
