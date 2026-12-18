<?php

use App\Enums\Role;
use App\Livewire\Dashboard\InvoiceForm;
use App\Livewire\Dashboard\InvoiceRecord;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Notifications\InvoiceIssued;
use App\Support\Finance\Invoices;
use App\Support\Settings\Settings;
use App\Support\Work\ServiceOrders;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function invoiceSetup(): array
{
    app(Settings::class)->save(['invoices.enabled' => true, 'invoices.legal_name' => 'Apxtract Ltd', 'invoices.tin' => '1000123456', 'invoices.vat_rate' => 18, 'invoices.bank_details' => 'Stanbic, acc 9030000000']);
    $client = userWithRole(Role::Client);
    $order = app(ServiceOrders::class)->orderCustom($client, 'Due diligence on a tin licence', 'Check the licence, the site and the title chain, report by March.');
    $order->update(['price_minor' => 150000, 'currency' => 'USD']);

    return [$client, $order->fresh()];
}

test('finance issues a numbered invoice with VAT; the client sees it; recording payment makes it a receipt', function () {
    Notification::fake();
    [$client, $order] = invoiceSetup();
    $finance = userWithRole(Role::FinanceOfficer);

    Livewire::actingAs($finance)->test(InvoiceForm::class, ['order' => $order])->assertSet('lines.0.unit', '1500')
        ->call('addLine')->set('lines.1.description', 'Site visit travel')->set('lines.1.quantity', '2')->set('lines.1.unit', '100')
        ->call('issue')->assertRedirect();
    $inv = Invoice::sole();
    expect($inv->number)->toBe('INV-'.now()->year.'-0001')->and($inv->subtotal_minor)->toBe(170000)->and($inv->vat_minor)->toBe(30600)->and($inv->total_minor)->toBe(200600)
        ->and($inv->seller['tin'])->toBe('1000123456');
    Notification::assertSentTo($client, InvoiceIssued::class);

    $this->actingAs($client)->get(route('dashboard.invoices.show', $inv))->assertOk()->assertSee('Stanbic')->assertSee('Invoice');
    $this->actingAs($client)->get(route('dashboard.invoices.print', $inv))->assertOk()->assertSee('Print or save as PDF');
    $this->actingAs(userWithRole(Role::Client))->get(route('dashboard.invoices.show', $inv))->assertForbidden();
    Livewire::actingAs($client)->test(InvoiceRecord::class, ['invoice' => $inv])->assertDontSee('Mark paid')->call('recordPayment')->assertForbidden();

    Livewire::actingAs($finance)->test(InvoiceRecord::class, ['invoice' => $inv])->set('paidRef', 'FT2612190001')->call('recordPayment')->assertHasNoErrors();
    expect($inv->fresh()->status)->toBe('paid');
    $this->actingAs($client)->get(route('dashboard.invoices.print', $inv))->assertSee('Receipt')->assertSee('FT2612190001');
    expect(AuditLog::where('action', 'invoice.paid')->exists())->toBeTrue();
});

test('numbers run on and are not reused after voiding; invoices are off by default; only finance issues', function () {
    [$client, $order] = invoiceSetup();
    $finance = userWithRole(Role::FinanceOfficer);
    $lines = [['description' => 'Report', 'quantity' => 1, 'unit' => '500']];
    $a = app(Invoices::class)->issue($finance, $order, $lines);
    app(Invoices::class)->void($finance, $a, 'Wrong amount on the first line.');
    $b = app(Invoices::class)->issue($finance, $order, $lines);
    expect($b->sequence)->toBe(2)->and($a->fresh()->status)->toBe('void');

    expect(fn () => app(Invoices::class)->issue(userWithRole(Role::Staff), $order, $lines))->toThrow(AuthorizationException::class);
    app(Settings::class)->save(['invoices.enabled' => false]);
    expect(fn () => app(Invoices::class)->issue($finance, $order, $lines))->toThrow(ValidationException::class, 'turned off');
});
