<?php

use App\Enums\Role;
use App\Livewire\Dashboard\InvoiceRecord;
use App\Livewire\Dashboard\Payments;
use App\Livewire\Dashboard\Settings as SettingsScreen;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\OnlinePayment;
use App\Models\User;
use App\Notifications\InvoiceIssued;
use App\Support\Finance\Invoices;
use App\Support\Finance\Reconciliation;
use App\Support\Settings\Settings;
use App\Support\Work\ServiceOrders;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

// FR-80, D-35: clients pay invoices through Pesapal; nothing is believed until Pesapal confirms it.

beforeEach(function () {
    seedRoles();
    $GLOBALS['pesapal'] = ['status_code' => 0, 'amount' => 2006.00, 'currency' => 'USD', 'reference' => null];
    Http::fake(function (Request $r) {
        $path = parse_url($r->url(), PHP_URL_PATH);

        return match (true) {
            str_ends_with($path, '/api/Auth/RequestToken') => $r['consumer_key'] === 'ck_test'
                ? Http::response(['token' => 'tok_1', 'expiryDate' => now()->addMinutes(5)->toIso8601String(), 'error' => null, 'status' => '200'])
                : Http::response(['token' => null, 'error' => ['error_type' => 'api_error', 'code' => 'invalid_consumer_key_or_secret_provided', 'message' => 'Invalid'], 'status' => '500']),
            str_ends_with($path, '/api/URLSetup/GetIpnList') => Http::response([]),
            str_ends_with($path, '/api/URLSetup/RegisterIPN') => Http::response(['url' => $r['url'], 'ipn_id' => 'ipn_123', 'error' => null, 'status' => '200']),
            str_ends_with($path, '/api/Transactions/SubmitOrderRequest') => Http::response([
                'order_tracking_id' => 'trk_'.$r['id'], 'merchant_reference' => $r['id'], 'error' => null, 'status' => '200',
                'redirect_url' => 'https://cybqa.pesapal.com/pesapaliframe/PesapalIframe3/Index/?OrderTrackingId=trk_'.$r['id'],
            ]),
            str_ends_with($path, '/api/Transactions/GetTransactionStatus') => Http::response([
                'payment_method' => 'Visa', 'payment_account' => '476173******0010', 'amount' => $GLOBALS['pesapal']['amount'],
                'confirmation_code' => 'CONF-1', 'status_code' => $GLOBALS['pesapal']['status_code'], 'currency' => $GLOBALS['pesapal']['currency'],
                'merchant_reference' => $GLOBALS['pesapal']['reference'] ?? OnlinePayment::where('tracking_id', $r['orderTrackingId'])->value('reference'),
                'description' => $GLOBALS['pesapal']['status_code'] === 2 ? 'Insufficient funds' : null,
                'error' => $GLOBALS['pesapal']['status_code'] === 0 ? ['error_type' => 'api_error', 'code' => 'payment_details_not_found', 'message' => 'Pending Payment'] : null,
                'status' => $GLOBALS['pesapal']['status_code'] === 0 ? '500' : '200',
            ]),
            str_ends_with($path, '/api/Transactions/RefundRequest') => Http::response(['status' => '200', 'message' => 'Refund request successfully']),
            default => Http::response('not found', 404),
        };
    });
});

/** An issued invoice of USD 2,006.00 and its client, with online payments on in the sandbox. */
function payableInvoice(): array
{
    app(Settings::class)->save(['payments.enabled' => true, 'payments.environment' => 'sandbox', 'payments.consumer_key' => 'ck_test', 'payments.consumer_secret' => 'cs_test']);
    app(Settings::class)->save(['invoices.enabled' => true, 'invoices.legal_name' => 'Apxtract Ltd', 'invoices.vat_rate' => 18]);
    $client = userWithRole(Role::Client);
    $order = app(ServiceOrders::class)->orderCustom($client, 'Due diligence on a tin licence', 'Check the licence, the site and the title chain, report by March.');
    $order->update(['price_minor' => 170000, 'currency' => 'USD']);
    $invoice = app(Invoices::class)->issue(userWithRole(Role::FinanceOfficer), $order, [['description' => 'Due diligence', 'quantity' => 1, 'unit' => '1700']]);

    return [$client, $invoice->fresh()];
}

function payOnline(User $client, Invoice $invoice): OnlinePayment
{
    Livewire::actingAs($client)->test(InvoiceRecord::class, ['invoice' => $invoice])->assertSee('Pay online')->call('pay')
        ->assertRedirect('https://cybqa.pesapal.com/pesapaliframe/PesapalIframe3/Index/?OrderTrackingId=trk_'.OnlinePayment::latest('id')->value('reference'));

    return OnlinePayment::latest('id')->first();
}

it('sends the client to Pesapal and marks the invoice paid only once Pesapal confirms it', function () {
    Notification::fake();
    [$client, $invoice] = payableInvoice();
    $payment = payOnline($client, $invoice);

    expect($payment->status)->toBe('pending')->and($payment->amount_minor)->toBe(200600)->and($payment->reference)->toStartWith('APX-'.$invoice->number.'-');
    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/SubmitOrderRequest') && $r['amount'] === 2006 && $r['currency'] === 'USD'
        && $r['notification_id'] === 'ipn_123' && $r['billing_address']['email_address'] === $client->email && $r->hasHeader('Authorization', 'Bearer tok_1')
        && $r['callback_url'] === route('payments.pesapal.return'));

    // Back from Pesapal before paying: nothing changes, and the page says so.
    $query = ['OrderTrackingId' => $payment->tracking_id, 'OrderMerchantReference' => $payment->reference, 'OrderNotificationType' => 'CALLBACKURL'];
    $this->get(route('payments.pesapal.return', $query))->assertRedirect(route('dashboard.invoices.show', $invoice))->assertSessionHas('payment', 'pending');
    expect($invoice->fresh()->status)->toBe('issued');

    // Pesapal's notification after payment: checked with Pesapal, then applied once, however often it comes.
    $GLOBALS['pesapal']['status_code'] = 1;
    $ipn = ['OrderTrackingId' => $payment->tracking_id, 'OrderMerchantReference' => $payment->reference, 'OrderNotificationType' => 'IPNCHANGE'];
    $this->get(route('payments.pesapal.ipn', $ipn))->assertOk()->assertExactJson([
        'orderNotificationType' => 'IPNCHANGE', 'orderTrackingId' => $payment->tracking_id, 'orderMerchantReference' => $payment->reference, 'status' => 200,
    ]);
    $this->get(route('payments.pesapal.ipn', $ipn))->assertJsonPath('status', 200);
    $this->get(route('payments.pesapal.return', $query))->assertSessionHas('payment', 'paid');

    $invoice->refresh();
    expect($invoice->status)->toBe('paid')->and($invoice->paid_method)->toBe('pesapal')->and($invoice->paid_ref)->toBe('CONF-1 (Visa)')
        ->and($payment->fresh()->applied_at)->not->toBeNull()->and(AuditLog::where('action', 'invoice.paid')->count())->toBe(1);
    Notification::assertSentToTimes($client, InvoiceIssued::class, 2); // the invoice, then the receipt

    // A made-up notification is checked and ignored.
    $this->get(route('payments.pesapal.ipn', ['OrderTrackingId' => 'forged', 'OrderMerchantReference' => 'x']))->assertJsonPath('status', 500);
});

it('keeps a payment that cannot settle the invoice and lists it for finance to refund', function () {
    [$client, $invoice] = payableInvoice();
    $payment = payOnline($client, $invoice);

    // Finance recorded a bank payment meanwhile: the online one is a second payment.
    $finance = userWithRole(Role::Admin);
    app(Invoices::class)->recordPayment($finance, $invoice, today()->toDateString(), 'bank-transfer', 'FT1');
    $GLOBALS['pesapal']['status_code'] = 1;
    $this->get(route('payments.pesapal.return', ['OrderTrackingId' => $payment->tracking_id, 'OrderMerchantReference' => $payment->reference]))
        ->assertSessionHas('payment', 'unapplied');
    expect($payment->fresh())->applied_at->toBeNull()->problem->toContain('second payment');

    $row = app(Reconciliation::class)->differences()->firstWhere('issue', 'online_unapplied');
    expect($row['ref'])->toBe($invoice->number)->and($row['amount'])->toContain('2,006');

    // Finance asks Pesapal to refund it; it leaves the list.
    Livewire::actingAs($finance)->test(InvoiceRecord::class, ['invoice' => $invoice])->call('startRefund', $payment->id)
        ->set('refundNote', 'short')->call('refund')->assertHasErrors('refundNote')
        ->set('refundNote', 'Paid twice: bank transfer FT1 arrived first')->call('refund')->assertHasNoErrors();
    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/RefundRequest') && $r['confirmation_code'] === 'CONF-1' && $r['amount'] === 2006);
    expect($payment->fresh()->refund_requested_at)->not->toBeNull()
        ->and(app(Reconciliation::class)->differences()->where('issue', 'online_unapplied'))->toBeEmpty();

    // The client cannot refund, and a different amount is never applied.
    Livewire::actingAs($client)->test(InvoiceRecord::class, ['invoice' => $invoice])->call('startRefund', $payment->id)->assertNotFound();
});

it('does not apply a payment of a different amount, records failures, and picks up missed notifications on schedule', function () {
    [$client, $invoice] = payableInvoice();
    $payment = payOnline($client, $invoice);

    $GLOBALS['pesapal']['status_code'] = 2;
    Artisan::call('apx:payments:check');
    expect($payment->fresh())->status->toBe('failed')->problem->toBe('Insufficient funds');

    $second = payOnline($client, $invoice);
    $GLOBALS['pesapal'] = ['status_code' => 1, 'amount' => 20.06, 'currency' => 'USD', 'reference' => null];
    Artisan::call('apx:payments:check');
    expect($second->fresh())->status->toBe('completed')->applied_at->toBeNull()->problem->toContain('Match it by hand')
        ->and($invoice->fresh()->status)->toBe('issued');

    // Pesapal's answer for another order is never applied to this one.
    $third = payOnline($client, $invoice);
    $GLOBALS['pesapal'] = ['status_code' => 1, 'amount' => 2006.00, 'currency' => 'USD', 'reference' => 'APX-SOMEONE-ELSE'];
    Artisan::call('apx:payments:check');
    expect($third->fresh()->status)->toBe('pending')->and($invoice->fresh()->status)->toBe('issued');
});

it('is off until an admin adds the keys, checks the account, and only the client sees Pay online', function () {
    [$client, $invoice] = payableInvoice();
    app(Settings::class)->save(['payments.enabled' => false]);
    Livewire::actingAs($client)->test(InvoiceRecord::class, ['invoice' => $invoice])->assertDontSee('Pay online')->call('pay')->assertForbidden();

    app(Settings::class)->save(['payments.enabled' => true]);
    Livewire::actingAs(userWithRole(Role::Client))->test(InvoiceRecord::class, ['invoice' => $invoice])->assertForbidden();
    Livewire::actingAs(userWithRole(Role::FinanceOfficer))->test(InvoiceRecord::class, ['invoice' => $invoice])->assertDontSee('Pay online');

    $admin = userWithRole(Role::Admin);
    Livewire::actingAs($admin)->test(SettingsScreen::class, ['group' => 'payments'])->call('checkPesapal')
        ->assertSet('testResult.ok', true)->assertSee('ipn_123')->assertDontSee('cs_test');
    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/RegisterIPN') && $r['url'] === route('payments.pesapal.ipn') && $r['ipn_notification_type'] === 'GET');

    app(Settings::class)->save(['payments.consumer_key' => 'wrong']);
    Livewire::actingAs($admin)->test(SettingsScreen::class, ['group' => 'payments'])->call('checkPesapal')
        ->assertSet('testResult.ok', false)->assertSee('refused the consumer key');

    app(Settings::class)->forgetSecret('payments.consumer_secret');
    Livewire::actingAs($admin)->test(SettingsScreen::class, ['group' => 'payments'])->set('values.enabled', true)->call('save')->assertHasErrors('values.enabled');
});

it('lists payments for finance on the Payments screen and checks a waiting one with Pesapal now', function () {
    [$client, $invoice] = payableInvoice();
    $payment = payOnline($client, $invoice);
    $finance = userWithRole(Role::FinanceOfficer);

    $this->actingAs($finance)->get(route('dashboard.payments'))->assertOk()->assertSee($payment->reference)->assertSee('Not paid yet');
    $this->actingAs($client)->get(route('dashboard.payments'))->assertForbidden();

    $GLOBALS['pesapal']['status_code'] = 1;
    Livewire::actingAs($finance)->test(Payments::class)
        ->assertSee('Check now')
        ->call('check', $payment->id)->assertDispatched('toast')
        ->assertSee('CONF-1');

    expect($payment->fresh()->status)->toBe('completed')->and($invoice->fresh()->status)->toBe('paid');

    Livewire::actingAs($finance)->test(Payments::class)
        ->set('status', 'pending')->assertDontSee($payment->reference)
        ->set('status', 'completed')->assertSee($payment->reference)
        ->set('q', 'nothing-like-this')->assertDontSee($payment->reference)
        ->set('source', 'recorded')->assertSee('No payments.');
});

it('checks every waiting payment with Pesapal at once', function () {
    [$client, $invoice] = payableInvoice();
    $payment = payOnline($client, $invoice);
    $GLOBALS['pesapal']['status_code'] = 2;

    Livewire::actingAs(userWithRole(Role::FinanceOfficer))->test(Payments::class)
        ->call('checkAll')->assertDispatched('toast', message: 'Checked with Pesapal: 1 changed.');

    expect($payment->fresh()->status)->toBe('failed')->and($payment->fresh()->problem)->toBe('Insufficient funds');
});
