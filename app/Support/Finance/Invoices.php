<?php

namespace App\Support\Finance;

use App\Enums\Permission;
use App\Enums\Scope;
use App\Models\Invoice;
use App\Models\Listing;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Notifications\InvoiceIssued;
use App\Support\Auditor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Invoices and receipts (FR-81). People with `invoices.issue` issue an invoice
 * on a service order, record its payment (the receipt) or void it with a
 * reason. Numbers run per year without gaps being reused. Refunds through a
 * payment partner wait for FR-80 (T-30).
 */
class Invoices
{
    public function __construct(private Auditor $auditor) {}

    /** @param list<array{description: string, quantity: int|float|string, unit: string|float}> $lines unit in major units */
    public function issue(User $user, ServiceOrder $order, array $lines, string $clientDetails = '', ?string $dueOn = null): Invoice
    {
        $this->allow($user);
        if (! setting('invoices.enabled')) {
            throw ValidationException::withMessages(['invoice' => __('Invoices are turned off in Settings → Invoices.')]);
        }
        if (! $order->client) {
            throw ValidationException::withMessages(['invoice' => __('This order has no client account to invoice.')]);
        }
        if (blank(setting('invoices.legal_name'))) {
            throw ValidationException::withMessages(['invoice' => __('Add the seller\'s legal name in Settings → Invoices first.')]);
        }
        $currency = $order->currency ?: (string) setting('formats.currency');
        $decimals = Listing::CURRENCIES[$currency] ?? 2;
        $clean = [];
        foreach ($lines as $i => $line) {
            $desc = trim((string) ($line['description'] ?? ''));
            if ($desc === '' && blank($line['unit'] ?? null)) {
                continue;
            }
            $qty = (float) ($line['quantity'] ?? 1);
            $unit = is_numeric($line['unit'] ?? null) ? (int) round((float) $line['unit'] * 10 ** $decimals) : -1;
            if (mb_strlen($desc) < 3 || $qty <= 0 || $qty > 10000 || $unit < 0) {
                throw ValidationException::withMessages(["lines.$i.description" => __('Each line needs a description, a quantity and a price.')]);
            }
            $clean[] = ['description' => mb_substr($desc, 0, 300), 'quantity' => $qty, 'unit_minor' => $unit];
        }
        if (! $clean) {
            throw ValidationException::withMessages(['lines.0.description' => __('Add at least one line.')]);
        }
        $subtotal = (int) array_sum(array_map(fn ($l) => (int) round($l['quantity'] * $l['unit_minor']), $clean));
        if ($subtotal <= 0) {
            throw ValidationException::withMessages(['lines.0.unit' => __('The total must be more than zero.')]);
        }
        $rate = (float) setting('invoices.vat_rate');
        $vat = (int) round($subtotal * $rate / 100);
        $issued = now(setting('formats.timezone'))->toDateString();
        $due = $dueOn ? Carbon::parse($dueOn)->toDateString() : now(setting('formats.timezone'))->addDays((int) setting('invoices.terms_days'))->toDateString();

        return DB::transaction(function () use ($user, $order, $clean, $subtotal, $rate, $vat, $currency, $issued, $due, $clientDetails) {
            $year = (int) substr($issued, 0, 4);
            $seq = (int) Invoice::where('year', $year)->lockForUpdate()->max('sequence') + 1;
            $invoice = Invoice::create([
                'number' => sprintf('%s-%d-%04d', setting('invoices.prefix') ?: 'INV', $year, $seq), 'year' => $year, 'sequence' => $seq,
                'service_order_id' => $order->id, 'client_id' => $order->client_id, 'client_name' => $order->client->name,
                'client_details' => trim($clientDetails) ?: null, 'currency' => $currency, 'lines' => $clean,
                'subtotal_minor' => $subtotal, 'vat_rate' => $rate, 'vat_label' => setting('invoices.vat_label') ?: 'VAT', 'vat_minor' => $vat, 'total_minor' => $subtotal + $vat,
                'seller' => ['legal_name' => setting('invoices.legal_name'), 'tin' => setting('invoices.tin'), 'address' => setting('invoices.address'),
                    'bank_details' => setting('invoices.bank_details'), 'footer' => setting('invoices.footer')],
                'issued_on' => $issued, 'due_on' => $due, 'issued_by' => $user->id,
            ]);
            $this->auditor->record('invoice.issued', $invoice, ['number' => $invoice->number, 'order' => $order->reference, 'total_minor' => $invoice->total_minor, 'currency' => $currency], actor: $user);
            $order->client->notify(new InvoiceIssued($invoice));

            return $invoice;
        });
    }

    public function recordPayment(User $user, Invoice $invoice, string $paidOn, string $method, string $reference): Invoice
    {
        $this->allow($user);
        if ($invoice->status !== 'issued') {
            throw ValidationException::withMessages(['paidOn' => __('Only an unpaid invoice can be marked paid.')]);
        }
        if (! array_key_exists($method, Invoice::METHODS)) {
            throw ValidationException::withMessages(['paidMethod' => __('Choose how it was paid.')]);
        }
        $on = Carbon::parse($paidOn);
        if ($on->isAfter(today()) || $on->isBefore($invoice->issued_on->copy()->subYear())) {
            throw ValidationException::withMessages(['paidOn' => __('Enter the date the money arrived.')]);
        }
        $invoice->update(['status' => 'paid', 'paid_on' => $on->toDateString(), 'paid_method' => $method, 'paid_ref' => trim($reference) ?: null, 'recorded_by' => $user->id]);
        $this->auditor->record('invoice.paid', $invoice, ['number' => $invoice->number, 'method' => $method, 'reference' => trim($reference)], actor: $user);
        $invoice->client?->notify(new InvoiceIssued($invoice, receipt: true));

        return $invoice;
    }

    public function void(User $user, Invoice $invoice, string $reason): void
    {
        $this->allow($user);
        if ($invoice->status === 'void') {
            throw ValidationException::withMessages(['voidReason' => __('This invoice is void already.')]);
        }
        if (mb_strlen(trim($reason)) < 10) {
            throw ValidationException::withMessages(['voidReason' => __('Say why, in at least 10 characters.')]);
        }
        $invoice->update(['status' => 'void', 'voided_at' => now(), 'void_reason' => trim($reason)]);
        $this->auditor->record('invoice.voided', $invoice, ['number' => $invoice->number, 'reason' => trim($reason), 'was_paid' => $invoice->paid_on !== null], actor: $user);
    }

    public static function canSee(User $user, Invoice $invoice): bool
    {
        return $user->can(Permission::FinanceView->value) || $user->can(Permission::InvoicesIssue->value)
            || $invoice->client_id === $user->id || ($invoice->order && $user->grant('service-orders.view') === Scope::All);
    }

    private function allow(User $user): void
    {
        if (! $user->can(Permission::InvoicesIssue->value)) {
            throw new AuthorizationException;
        }
    }
}
