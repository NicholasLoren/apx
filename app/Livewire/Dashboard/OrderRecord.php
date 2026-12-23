<?php

namespace App\Livewire\Dashboard;

use App\Enums\OrderStatus;
use App\Enums\Permission;
use App\Models\Listing;
use App\Models\OnlinePayment;
use App\Models\Order;
use App\Models\OrderMessage;
use App\Models\Payout;
use App\Support\Exchange\Orders;
use App\Support\Exchange\Reputation;
use App\Support\Finance\Commission;
use App\Support\Finance\Payouts;
use App\Support\Payments\OnlinePayments;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * An exchange order's page (FR-73 to FR-76): the terms on the table and their
 * history, the next step for each side, and the order chat. The chat polls
 * every few seconds while the page is visible (real time comes later, D-29).
 * Every action goes through App\Support\Exchange\Orders, which checks who may
 * do what.
 */
class OrderRecord extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $orderId;

    public string $body = '';

    public array $files = [];

    /** A recorded voice note, uploaded by the browser's recorder. */
    public $voice = null;

    public bool $countering = false;

    /** @var array{quantity: string, price: string, payment_method: string, handover: string, inspection_days: string, terms: string} */
    public array $counter = [];

    public string $reason = '';

    public string $handoverNote = '';

    public array $handoverFiles = [];

    public int $stars = 0;

    public string $comment = '';

    public string $outcome = '';

    public string $resolution = '';

    public string $reportReason = '';

    public string $paymentDetails = '';

    public string $paidOn = '';

    public string $paymentReference = '';

    public string $paymentNote = '';

    public array $proofFiles = [];

    public string $notReceivedReason = '';

    /** FR-85: the online payment finance is refunding, and why. */
    #[Locked]
    public ?int $refundId = null;

    public string $refundNote = '';

    public function mount(Order $order, Orders $orders): void
    {
        abort_unless($order->visibleTo(auth()->user()), 403);
        $this->orderId = $order->id;
        $orders->markRead(auth()->user(), $order);
        $this->resetCounter($order);
        // The seller's details from this order, or from their last one, to save typing.
        $this->paymentDetails = (string) ($order->payment_details ?? ($order->seller_id === auth()->id()
            ? Order::where('seller_id', $order->seller_id)->whereNotNull('payment_details')->latest('payment_details_at')->value('payment_details') : ''));
        $this->paidOn = now()->toDateString();
    }

    private function order(): Order
    {
        $order = Order::with('listing', 'buyer', 'seller', 'proposals.user')->findOrFail($this->orderId);
        abort_unless($order->visibleTo(auth()->user()), 403);

        return $order;
    }

    private function resetCounter(Order $order): void
    {
        $p = $order->currentProposal();
        $decimals = Listing::CURRENCIES[$order->currency] ?? 2;
        $this->counter = [
            'quantity' => $p ? rtrim(rtrim(sprintf('%.3f', $p->quantity), '0'), '.') : '',
            'price' => $p ? (string) ($p->price_minor / (10 ** $decimals)) : '',
            'payment_method' => (string) $p?->payment_method,
            'handover' => (string) $p?->handover,
            'inspection_days' => (string) ($p->inspection_days ?? 0),
            'terms' => (string) $p?->terms,
        ];
    }

    /** Polled while the page is open: keeps the chat current and marks it read. */
    public function poll(Orders $orders): void
    {
        $orders->markRead(auth()->user(), $this->order());
    }

    public function send(Orders $orders): void
    {
        $this->validate($this->fileRules('files') + ['voice' => ['nullable', 'file', 'mimetypes:'.implode(',', OrderMessage::VOICE_TYPES), 'max:'.setting('uploads.document_mb') * 1024]],
            $this->fileMessages('files') + ['voice.mimetypes' => __('That recording could not be read. Try again, or attach it as a file.'), 'voice.max' => __('The voice note is too long.')]);
        $orders->post(auth()->user(), $this->order(), $this->body, $this->files, $this->voice);
        $this->reset('body', 'files', 'voice');
        $this->dispatch('voice-sent');
    }

    public function discardVoice(): void
    {
        $this->reset('voice');
    }

    public function removeFile(int $index): void
    {
        unset($this->files[$index]);
        $this->files = array_values($this->files);
    }

    public function propose(Orders $orders): void
    {
        $orders->propose(auth()->user(), $this->order(), $this->counter);
        $this->countering = false;
        $this->toast(__('Your proposal is with the other side.'));
    }

    public function accept(Orders $orders, int $proposalId): void
    {
        $order = $orders->accept(auth()->user(), $this->order(), $proposalId);
        $this->toast(__('Terms agreed. Reference :reference.', ['reference' => $order->reference]));
    }

    public function cancel(Orders $orders): void
    {
        $orders->cancel(auth()->user(), $this->order(), $this->reason);
        $this->reset('reason');
        $this->toast(__('Order cancelled.'));
    }

    public function savePaymentDetails(Orders $orders): void
    {
        $order = $orders->setPaymentDetails(auth()->user(), $this->order(), $this->paymentDetails);
        $this->toast($order->wasChanged('payment_details') ? __('Payment details sent to the buyer.') : __('No change.'));
    }

    public function recordPayment(Orders $orders): void
    {
        $this->validate($this->fileRules('proofFiles'), $this->fileMessages('proofFiles'));
        $orders->recordPayment(auth()->user(), $this->order(), ['paid_on' => $this->paidOn, 'reference' => $this->paymentReference, 'note' => $this->paymentNote], $this->proofFiles);
        $this->reset('paymentReference', 'paymentNote', 'proofFiles');
        $this->toast(__('Payment recorded. The seller will confirm when it arrives.'));
    }

    /** FR-85: pay APXTRACT online through Pesapal; the money is held until the order is complete. */
    public function payOnline(OnlinePayments $payments): void
    {
        $this->redirect($payments->start(auth()->user(), $this->order()));
    }

    /** Finance asks Pesapal to give an online payment back (a refunded or cancelled order, a second payment). */
    public function startRefund(int $id): void
    {
        abort_unless(auth()->user()->can(Permission::FinanceView->value) && auth()->user()->can(Permission::InvoicesIssue->value), 403);
        $this->refundId = $this->onlinePayment($id)->id;
        $this->refundNote = '';
    }

    public function refund(OnlinePayments $payments): void
    {
        abort_unless($this->refundId, 404);
        $payments->refund(auth()->user(), $this->onlinePayment($this->refundId), $this->refundNote);
        $this->reset('refundId', 'refundNote');
        $this->toast(__('Refund requested. Approve it in the Pesapal merchant account.'));
    }

    private function onlinePayment(int $id): OnlinePayment
    {
        return OnlinePayment::where('payable_type', (new Order)->getMorphClass())->where('payable_id', $this->orderId)->findOrFail($id);
    }

    public function confirmPayment(Orders $orders): void
    {
        $orders->confirmPayment(auth()->user(), $this->order());
        $this->toast(__('Payment confirmed. Next: the handover.'));
    }

    public function paymentNotReceived(Orders $orders): void
    {
        $orders->paymentNotReceived(auth()->user(), $this->order(), $this->notReceivedReason);
        $this->reset('notReceivedReason');
        $this->toast(__('The buyer has been told the payment has not arrived.'));
    }

    public function fulfil(Orders $orders): void
    {
        $this->validate($this->fileRules('handoverFiles') + ['handoverNote' => ['nullable', 'string', 'max:2000']], $this->fileMessages('handoverFiles'));
        $orders->fulfil(auth()->user(), $this->order(), $this->handoverNote, $this->handoverFiles);
        $this->reset('handoverNote', 'handoverFiles');
        $this->toast(__('Marked as handed over. The buyer has been told.'));
    }

    public function confirmReceipt(Orders $orders): void
    {
        $orders->confirmReceipt(auth()->user(), $this->order());
        $this->toast(__('Order complete. Thank you.'));
    }

    public function dispute(Orders $orders): void
    {
        $orders->dispute(auth()->user(), $this->order(), $this->reason);
        $this->reset('reason');
        $this->toast(__('Dispute opened. Our team has been told.'));
    }

    public function resolve(Orders $orders): void
    {
        $orders->resolve(auth()->user(), $this->order(), $this->outcome, $this->resolution);
        $this->reset('outcome', 'resolution');
        $this->toast(__('Dispute settled. Both sides have been told.'));
    }

    public function rate(Orders $orders): void
    {
        $orders->rate(auth()->user(), $this->order(), $this->stars, $this->comment);
        $this->toast(__('Thank you for rating.'));
    }

    public function report(Orders $orders, int $messageId): void
    {
        $message = OrderMessage::where('order_id', $this->orderId)->findOrFail($messageId);
        $orders->report(auth()->user(), $message, $this->reportReason);
        $this->reset('reportReason');
        $this->toast(__('Reported. Our team will look at it.'));
    }

    public function block(Orders $orders, bool $block = true): void
    {
        $order = $this->order();
        abort_unless($order->involves(auth()->user()) && $order->counterpart(auth()->user()), 403);
        $orders->block(auth()->user(), $order->counterpart(auth()->user()), $block);
        $this->toast($block ? __('Blocked. Neither of you can start a new order with the other. This order stays on record.') : __('Unblocked.'));
    }

    private function fileRules(string $key): array
    {
        return [$key => ['array', 'max:5'], "$key.*" => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:'.setting('uploads.document_mb') * 1024]];
    }

    private function fileMessages(string $key): array
    {
        return ["$key.max" => __('Attach up to 5 files at a time.'), "$key.*.mimes" => __('Attach photos (JPEG, PNG, WebP) or PDFs.'), "$key.*.max" => __('Each file can be up to ').setting('uploads.document_mb').' MB.'];
    }

    private function toast(string $message): void
    {
        $this->dispatch('toast', message: $message);
    }

    public function render()
    {
        $order = $this->order();
        $user = auth()->user();
        $role = $order->role($user);
        $current = $order->currentProposal();
        $other = $role ? $order->counterpart($user) : null;
        $party = $role !== null && $user->grant('orders.update') !== null;

        return view('livewire.dashboard.order-record', [
            'order' => $order,
            'role' => $role,
            'party' => $party,
            'other' => $other,
            'current' => $current,
            'canAccept' => $party && $order->status === OrderStatus::PendingConfirmation && $current && $current->user_id !== $user->id,
            'messages' => $order->messages()->with('user:id,name', 'media')->reorder('id', 'desc')->limit(200)->get()->reverse()->values(),
            'staff' => $user->can(Permission::OrdersResolve->value) && ! $order->involves($user),
            'reputation' => collect(['seller' => $order->seller, 'buyer' => $order->buyer])->filter()->map(fn ($u) => Reputation::for($u)),
            'blocked' => $other ? Orders::blocked($user, $other) : false,
            'myRating' => $role ? $order->ratings()->where('rater_id', $user->id)->first() : null,
            'theirRating' => $role && $other ? $order->ratings()->where('rater_id', $other->id)->first() : null,
            'listing' => $order->listing,
            'payments' => $order->payments()->with('media', 'user:id,name')->get(),
            // FR-83, FR-85: charges, paying online and the money held for the seller.
            'charges' => $order->commission ?? ($current && $order->status === OrderStatus::PendingConfirmation ? app(Commission::class)->preview($order, $current->totalMinor()) : null),
            'canPayOnline' => $role === 'buyer' && app(OnlinePayments::class)->canPayOrder($user, $order),
            'onlineAmount' => OnlinePayments::orderAmount($order),
            'onlinePayments' => OnlinePayment::where('payable_type', $order->getMorphClass())->where('payable_id', $order->id)->latest('id')->limit(10)->get(),
            'held' => Payouts::received($order),
            'payout' => Payout::whereMorphedTo('payable', $order)->latest('id')->first(),
            'finance' => $user->can(Permission::FinanceView->value),
            'canRefund' => $user->can(Permission::FinanceView->value) && $user->can(Permission::InvoicesIssue->value),
            'testMode' => setting('payments.environment') !== 'live',
        ]);
    }
}
