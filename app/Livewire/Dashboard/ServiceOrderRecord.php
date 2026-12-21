<?php

namespace App\Livewire\Dashboard;

use App\Enums\Permission;
use App\Enums\ServiceOrderStatus as S;
use App\Models\Invoice;
use App\Models\Listing;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Support\Work\ServiceOrders;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * A service order's page (FR-70, FR-71): what was asked, the timeline of
 * steps, messages and deliveries, and the one next step for whoever looks.
 */
class ServiceOrderRecord extends Component
{
    use WithFileUploads;

    public const FILE_TYPES = 'pdf,jpg,jpeg,png,webp,docx,xlsx,csv';

    #[Locked]
    public int $orderId;

    public string $body = '';

    public array $files = [];

    public string $note = '';

    public array $deliveryFiles = [];

    public string $comments = '';

    public int $rating = 0;

    public string $feedback = '';

    public bool $publicConsent = false;

    public string $price = '';

    public string $currency = 'USD';

    public string $dueOn = '';

    public string $reason = '';

    public string $assignee = '';

    /** FR-72 */
    public string $disputeReason = '';

    public array $disputeFiles = [];

    public string $outcome = '';

    public string $refund = '';

    public string $decision = '';

    public function mount(ServiceOrder $order, ServiceOrders $orders): void
    {
        $order = ServiceOrder::findOrFail($order->id); // decide on the stored record, not the copy handed in
        abort_unless($orders->canSee(auth()->user(), $order), 403);
        $this->orderId = $order->id;
        $this->currency = $order->currency ?? setting('formats.currency');
        $this->price = $order->price_minor !== null ? (string) ($order->price_minor / 10 ** (Listing::CURRENCIES[$this->currency] ?? 2)) : '';
        $this->assignee = (string) ($order->assignee_id ?? '');
    }

    private function order(): ServiceOrder
    {
        return ServiceOrder::findOrFail($this->orderId);
    }

    private function fileRules(string $key): array
    {
        return [$key => ['array', 'max:6'], "$key.*" => ['file', 'mimes:'.self::FILE_TYPES, 'max:'.setting('uploads.document_mb') * 1024]];
    }

    private function fileMessages(string $key): array
    {
        return ["$key.max" => __('Attach up to 6 files at a time.'), "$key.*.mimes" => __('Attach PDFs, photos, Word, Excel or CSV files.'), "$key.*.max" => __('Each file can be up to ').setting('uploads.document_mb').' MB.'];
    }

    public function send(ServiceOrders $orders): void
    {
        $this->validate($this->fileRules('files') + ['body' => ['nullable', 'string', 'max:4000']], $this->fileMessages('files'));
        $orders->post(auth()->user(), $this->order(), $this->body, $this->files);
        $this->reset('body', 'files');
    }

    public function assign(ServiceOrders $orders): void
    {
        $user = $this->assignee === '' ? null : User::findOrFail((int) $this->assignee);
        $orders->assign(auth()->user(), $this->order(), $user);
        $this->dispatch('toast', message: $user ? __('Assigned to :name.', ['name' => $user->name]) : __('Taken into review.'));
    }

    public function accept(ServiceOrders $orders): void
    {
        $this->validate(['price' => ['nullable', 'numeric', 'min:0', 'max:100000000000'], 'currency' => ['required', Rule::in((array) setting('formats.currencies'))], 'dueOn' => ['nullable', 'date']],
            ['price.numeric' => __('Enter the price as a number.')]);
        $minor = $this->price === '' ? null : (int) round(((float) $this->price) * 10 ** (Listing::CURRENCIES[$this->currency] ?? 2));
        $orders->accept(auth()->user(), $this->order(), $minor, $this->currency, $this->dueOn ?: null);
        $this->dispatch('toast', message: __('Accepted. The client has been told work has started.'));
    }

    public function deliver(ServiceOrders $orders): void
    {
        $this->validate($this->fileRules('deliveryFiles') + ['note' => ['nullable', 'string', 'max:4000']], $this->fileMessages('deliveryFiles'));
        $orders->deliver(auth()->user(), $this->order(), $this->note, $this->deliveryFiles);
        $this->reset('note', 'deliveryFiles');
        $this->dispatch('toast', message: __('Delivered. The client has been asked to review it.'));
    }

    public function revise(ServiceOrders $orders): void
    {
        $orders->requestRevision(auth()->user(), $this->order(), $this->comments);
        $this->reset('comments');
        $this->dispatch('toast', message: __('Sent. They will deliver again.'));
    }

    public function approve(ServiceOrders $orders): void
    {
        $orders->approve(auth()->user(), $this->order(), $this->rating, $this->feedback, $this->publicConsent);
        $this->reset('rating', 'feedback', 'publicConsent');
        $this->dispatch('toast', message: __('Approved. Thank you for the review.'));
    }

    public function close(ServiceOrders $orders): void
    {
        $orders->close(auth()->user(), $this->order());
    }

    public function cancel(ServiceOrders $orders): void
    {
        $orders->cancel(auth()->user(), $this->order(), $this->reason);
        $this->reset('reason');
        $this->dispatch('toast', message: __('Cancelled.'));
    }

    public function dispute(ServiceOrders $orders): void
    {
        $this->resetErrorBag();
        $this->validate($this->fileRules('disputeFiles'), $this->fileMessages('disputeFiles'));
        $orders->dispute(auth()->user(), $this->order(), $this->disputeReason, $this->disputeFiles);
        $this->reset('disputeReason', 'disputeFiles');
        $this->dispatch('toast', message: __('Dispute opened. Our team will look at it and write to you both.'));
    }

    public function settle(ServiceOrders $orders): void
    {
        $this->resetErrorBag();
        $order = $this->order();
        $minor = is_numeric($this->refund) ? (int) round((float) $this->refund * 10 ** (Listing::CURRENCIES[$order->currency ?? 'USD'] ?? 2)) : null;
        $orders->settleDispute(auth()->user(), $order, $this->outcome, $minor, $this->decision);
        $this->reset('outcome', 'refund', 'decision');
        $this->dispatch('toast', message: __('Dispute settled. Both sides are told.'));
    }

    public function render(ServiceOrders $orders)
    {
        $order = $this->order()->load('client', 'assignee', 'profile', 'consultation', 'package.service', 'review', 'events.user', 'events.media');
        $user = auth()->user();
        $team = $orders->isTeam($user);
        $role = $order->role($user);

        return view('livewire.dashboard.service-order-record', [
            'order' => $order, 'team' => $team, 'role' => $role,
            'worker' => $team || $role === 'assignee',
            'invoices' => Invoice::where('service_order_id', $order->id)->when(! $user->can(Permission::FinanceView->value) && ! $user->can(Permission::InvoicesIssue->value), fn ($q) => $q->where('client_id', $user->id))->latest('id')->get(),
            'canInvoice' => $user->can(Permission::InvoicesIssue->value) && $order->client_id && ! in_array($order->status, [S::Draft, S::Cancelled], true),
            'canDispute' => in_array($role, ['client', 'assignee'], true) && ! $order->disputed_at && in_array($order->status, [S::Active, S::Delivered, S::InRevision, S::Approved, S::Closed], true),
            'canSettle' => $order->disputeOpen() && $user->can(Permission::OrdersResolve->value) && ! $order->involves($user),
            'client' => $role === 'client',
            'workers' => $team && in_array($order->status, [S::Submitted, S::InReview, S::Active, S::InRevision], true) ? ServiceOrders::workers()->reject(fn ($u) => $u->id === $order->client_id)->pluck('name', 'id')->all() : [],
            'currencies' => array_combine((array) setting('formats.currencies'), (array) setting('formats.currencies')) ?: ['USD' => 'USD'],
        ]);
    }
}
