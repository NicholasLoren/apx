<?php

namespace App\Livewire\Dashboard;

use App\Enums\Permission;
use App\Models\Listing;
use App\Models\ServiceOrder;
use App\Support\Finance\Commission;
use App\Support\Finance\Invoices;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Issue an invoice for a service order (FR-81). */
class InvoiceForm extends Component
{
    #[Locked]
    public int $orderId;

    /** @var list<array{description: string, quantity: string, unit: string}> */
    public array $lines = [];

    public string $clientDetails = '';

    public string $dueOn = '';

    public function mount(ServiceOrder $order): void
    {
        abort_unless(auth()->user()->can(Permission::InvoicesIssue->value), 403);
        $order = ServiceOrder::findOrFail($order->id);
        $this->orderId = $order->id;
        $price = $order->price_minor !== null ? (string) ($order->price_minor / 10 ** (Listing::CURRENCIES[$order->currency ?? 'USD'] ?? 2)) : '';
        $this->lines = [['description' => $order->title, 'quantity' => '1', 'unit' => $price]];
        // FR-83: the client's part of the commission, when the order was agreed with the client paying it.
        if ($buyer = Commission::buyerPart($order)) {
            $this->lines[] = ['description' => __('Platform fee (:rate% of the agreed price)', ['rate' => $order->commission['rate']]), 'quantity' => '1',
                'unit' => (string) ($buyer / 10 ** (Listing::CURRENCIES[$order->currency ?? 'USD'] ?? 2))];
        }
        $this->dueOn = now(setting('formats.timezone'))->addDays((int) setting('invoices.terms_days'))->toDateString();
    }

    public function addLine(): void
    {
        if (count($this->lines) < 20) {
            $this->lines[] = ['description' => '', 'quantity' => '1', 'unit' => ''];
        }
    }

    public function removeLine(int $i): void
    {
        unset($this->lines[$i]);
        $this->lines = array_values($this->lines);
    }

    public function issue(Invoices $invoices)
    {
        $this->resetErrorBag();
        $invoice = $invoices->issue(auth()->user(), ServiceOrder::findOrFail($this->orderId), $this->lines, $this->clientDetails, $this->dueOn ?: null);
        session()->flash('toast', "Invoice {$invoice->number} issued. The client gets an email.");

        return $this->redirectRoute('dashboard.invoices.show', $invoice, navigate: true);
    }

    public function render()
    {
        return view('livewire.dashboard.invoice-form', ['order' => ServiceOrder::with('client')->findOrFail($this->orderId)]);
    }
}
