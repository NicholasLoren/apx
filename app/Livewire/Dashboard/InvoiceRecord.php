<?php

namespace App\Livewire\Dashboard;

use App\Enums\Permission;
use App\Models\Invoice;
use App\Models\OnlinePayment;
use App\Support\Finance\Invoices;
use App\Support\Payments\OnlinePayments;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** One invoice (FR-81): the document, and for finance, recording payment or voiding. */
class InvoiceRecord extends Component
{
    #[Locked]
    public int $invoiceId;

    public string $paidOn = '';

    public string $paidMethod = 'bank-transfer';

    public string $paidRef = '';

    public string $voidReason = '';

    /** The online payment finance is refunding, and why. */
    #[Locked]
    public ?int $refundId = null;

    public string $refundNote = '';

    public function mount(Invoice $invoice): void
    {
        $invoice = Invoice::findOrFail($invoice->id);
        abort_unless(Invoices::canSee(auth()->user(), $invoice), 403);
        $this->invoiceId = $invoice->id;
        $this->paidOn = today()->toDateString();
    }

    public function recordPayment(Invoices $invoices): void
    {
        $this->resetErrorBag();
        $invoices->recordPayment(auth()->user(), Invoice::findOrFail($this->invoiceId), $this->paidOn, $this->paidMethod, $this->paidRef);
        $this->dispatch('toast', message: __('Payment recorded. The client gets the receipt.'));
    }

    /** The client pays online: off to Pesapal's page (FR-80). */
    public function pay(OnlinePayments $payments): void
    {
        $this->resetErrorBag();
        $this->redirect($payments->start(auth()->user(), Invoice::findOrFail($this->invoiceId)));
    }

    /** Ask Pesapal again about this invoice's waiting payments. */
    public function checkPayments(OnlinePayments $payments): void
    {
        $invoice = Invoice::findOrFail($this->invoiceId);
        abort_unless(Invoices::canSee(auth()->user(), $invoice), 403);
        foreach ($invoice->onlinePayments()->where('status', 'pending')->whereNotNull('tracking_id')->get() as $payment) {
            rescue(fn () => $payments->refresh($payment), report: false);
        }
        $this->dispatch('toast', message: __('Checked with Pesapal.'));
    }

    public function startRefund(int $id): void
    {
        abort_unless($this->paymentOfThisInvoice($id)?->refundable(), 404);
        $this->refundId = $id;
        $this->refundNote = '';
    }

    public function refund(OnlinePayments $payments): void
    {
        $this->resetErrorBag();
        $payment = $this->paymentOfThisInvoice((int) $this->refundId) ?? abort(404);
        $payments->refund(auth()->user(), $payment, $this->refundNote);
        $this->reset('refundId', 'refundNote');
        $this->dispatch('toast', message: __('Refund requested. Approve it in the Pesapal merchant account; the money then goes back to the client.'));
    }

    private function paymentOfThisInvoice(int $id): ?OnlinePayment
    {
        return OnlinePayment::where('payable_type', (new Invoice)->getMorphClass())->where('payable_id', $this->invoiceId)->find($id);
    }

    public function void(Invoices $invoices): void
    {
        $this->resetErrorBag();
        $invoices->void(auth()->user(), Invoice::findOrFail($this->invoiceId), $this->voidReason);
        $this->reset('voidReason');
        $this->dispatch('toast', message: __('Invoice voided. Its number is not reused.'));
    }

    public function render()
    {
        $invoice = Invoice::with('order', 'onlinePayments')->findOrFail($this->invoiceId);
        $user = auth()->user();

        return view('livewire.dashboard.invoice-record', [
            'invoice' => $invoice,
            'finance' => $user->can(Permission::InvoicesIssue->value),
            'refunds' => $user->can(Permission::InvoicesIssue->value) && $user->can(Permission::FinanceView->value),
            'canPay' => app(OnlinePayments::class)->canPay($user, $invoice),
            'payments' => $invoice->onlinePayments->take(10),
        ]);
    }
}
