<?php

namespace App\Livewire\Dashboard;

use App\Enums\Permission;
use App\Models\Invoice;
use App\Support\Finance\Invoices;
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

    public function void(Invoices $invoices): void
    {
        $this->resetErrorBag();
        $invoices->void(auth()->user(), Invoice::findOrFail($this->invoiceId), $this->voidReason);
        $this->reset('voidReason');
        $this->dispatch('toast', message: __('Invoice voided. Its number is not reused.'));
    }

    public function render()
    {
        return view('livewire.dashboard.invoice-record', [
            'invoice' => Invoice::with('order')->findOrFail($this->invoiceId),
            'finance' => auth()->user()->can(Permission::InvoicesIssue->value),
        ]);
    }
}
