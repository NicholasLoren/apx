<?php

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Livewire\Dashboard\CommissionRates;
use App\Livewire\Dashboard\Money;
use App\Livewire\Dashboard\OrderRecord;
use App\Livewire\Dashboard\Payouts as PayoutsScreen;
use App\Livewire\Dashboard\Settings as SettingsScreen;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\ListingType;
use App\Models\OnlinePayment;
use App\Models\Payout;
use App\Notifications\PayoutUpdated;
use App\Support\Exchange\Orders;
use App\Support\Finance\Commission;
use App\Support\Finance\Payouts;
use App\Support\Finance\Reconciliation;
use App\Support\Payments\OnlinePayments;
use App\Support\Reports\Reports;
use App\Support\Settings\Settings;
use App\Support\Work\ServiceOrders;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

// FR-83 commission, FR-84 payouts, FR-85 protected payment.

beforeEach(function () {
    seedRoles();
    $GLOBALS['pesapal'] = ['status_code' => 1, 'amount' => null];
    Http::fake(function (Request $r) {
        $path = parse_url($r->url(), PHP_URL_PATH);

        return match (true) {
            str_ends_with($path, '/api/Auth/RequestToken') => Http::response(['token' => 'tok_1', 'expiryDate' => now()->addMinutes(5)->toIso8601String(), 'error' => null, 'status' => '200']),
            str_ends_with($path, '/api/URLSetup/GetIpnList') => Http::response([['url' => route('payments.pesapal.ipn'), 'ipn_id' => 'ipn_123']]),
            str_ends_with($path, '/api/Transactions/SubmitOrderRequest') => Http::response(['order_tracking_id' => 'trk_'.$r['id'], 'merchant_reference' => $r['id'], 'status' => '200',
                'redirect_url' => 'https://cybqa.pesapal.com/pay/?OrderTrackingId=trk_'.$r['id']]),
            str_ends_with($path, '/api/Transactions/GetTransactionStatus') => (function () use ($r) {
                $p = OnlinePayment::where('tracking_id', $r['orderTrackingId'])->first();

                return Http::response(['payment_method' => 'Visa', 'payment_account' => '476173******0010', 'confirmation_code' => 'CONF-'.$p->id,
                    'amount' => $GLOBALS['pesapal']['amount'] ?? $p->amount_minor / 100, 'currency' => $p->currency, 'merchant_reference' => $p->reference,
                    'status_code' => $GLOBALS['pesapal']['status_code'], 'error' => null, 'status' => '200']);
            })(),
            str_ends_with($path, '/api/Transactions/RefundRequest') => Http::response(['status' => '200', 'message' => 'Refund request successfully']),
            default => Http::response('not found', 404),
        };
    });
});

function commissionOn(array $more = []): void
{
    app(Settings::class)->save($more + ['commission.enabled' => true, 'commission.rate_ore' => 5, 'commission.bearer' => 'seller', 'commission.due' => 'completed']);
    app(Settings::class)->save(['invoices.enabled' => true, 'invoices.legal_name' => 'Apxtract Ltd', 'invoices.vat_rate' => 0]);
}

function tradeProof(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('transfer.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
}

function onlineOn(): void
{
    app(Settings::class)->save(['payments.enabled' => true, 'payments.exchange_enabled' => true, 'payments.consumer_key' => 'ck', 'payments.consumer_secret' => 'cs']);
}

/** 10 t at USD 2,900: USD 29,000 agreed. */
function agreedTrade(): array
{
    $offer = exchangeOffer();
    $buyer = userWithRole(Role::Client);
    $order = app(Orders::class)->start($buyer, $offer, ['quantity' => '10', 'price' => '2900', 'payment_method' => 'bank-transfer', 'handover' => 'inspection', 'inspection_days' => '3']);
    app(Orders::class)->accept($offer->owner, $order, $order->currentProposal()->id);

    return [$order->fresh(), $buyer, $offer->owner];
}

/** The buyer pays online and Pesapal's notification arrives. */
function paidOnline($order, $buyer): OnlinePayment
{
    Livewire::actingAs($buyer)->test(OrderRecord::class, ['order' => $order])->call('payOnline')->assertRedirectContains('cybqa.pesapal.com');
    $payment = OnlinePayment::latest('id')->first();
    test()->get(route('payments.pesapal.ipn', ['OrderTrackingId' => $payment->tracking_id, 'OrderMerchantReference' => $payment->reference, 'OrderNotificationType' => 'IPNCHANGE']))
        ->assertJson(['status' => 200]);

    return $payment->fresh();
}

it('charges no commission while it is off', function () {
    [$order] = agreedTrade();
    expect($order->commission)->toBeNull()->and($order->commission_minor)->toBeNull();
});

it('fixes the rule when terms are agreed and invoices the seller when the order completes', function () {
    Notification::fake();
    commissionOn();
    [$order, $buyer, $seller] = agreedTrade();

    expect($order->commission)->toMatchArray(['trade' => 'ore', 'rate' => 5.0, 'bearer' => 'seller', 'minor' => 145000, 'seller_minor' => 145000, 'buyer_minor' => 0])
        ->and($order->commission_minor)->toBe(145000);
    // A later change in Settings does not touch an agreed order.
    app(Settings::class)->save(['commission.rate_ore' => 10]);
    expect($order->fresh()->commission['rate'])->toEqual(5);

    Livewire::actingAs($seller)->test(OrderRecord::class, ['order' => $order])->assertSee('5% commission, paid by the seller')->assertSee('$27,550');

    $orders = app(Orders::class);
    $orders->setPaymentDetails($seller, $order, 'Stanbic, Apex Mining Ltd, 9030012345678');
    $orders->recordPayment($buyer, $order->fresh(), ['paid_on' => today()->toDateString(), 'reference' => 'TT-1'], [tradeProof()]);
    $orders->confirmPayment($seller, $order->fresh());
    expect(Invoice::where('kind', 'commission')->count())->toBe(0); // due on completion

    $orders->fulfil($seller, $order->fresh(), null);
    $orders->confirmReceipt($buyer, $order->fresh());

    $invoice = Invoice::where('kind', 'commission')->sole();
    expect($invoice->client_id)->toBe($seller->id)->and($invoice->total_minor)->toBe(145000)->and($invoice->subject_id)->toBe($order->id)
        ->and($order->fresh()->commission_charged_at)->not->toBeNull()
        ->and(Payout::count())->toBe(0); // the buyer paid the seller directly: nothing held
    $report = app(Reports::class)->build('month', CarbonImmutable::now()->startOfMonth(), CarbonImmutable::now(), true);
    expect($report['rows']['commission_USD']['total'])->toBe('$1,450');
});

it('holds an online payment until the order is complete, then pays the seller less commission', function () {
    Notification::fake();
    commissionOn(['commission.bearer' => 'split', 'commission.collection' => 'deduct']);
    onlineOn();
    [$order, $buyer, $seller] = agreedTrade();
    // 5% of 29,000 = 1,450, split 725 / 725: the buyer pays 29,725 online.
    expect(OnlinePayments::orderAmount($order))->toBe(2972500);
    Livewire::actingAs($buyer)->test(OrderRecord::class, ['order' => $order])->assertSee('Pay $29,725 online')->assertSee('Buyer pays');

    $payment = paidOnline($order, $buyer);
    $order->refresh();
    expect($payment->applied_at)->not->toBeNull()->and($order->status)->toBe(OrderStatus::AwaitingDelivery)
        ->and($order->payments()->sole()->only(['psp', 'status', 'amount_minor']))->toBe(['psp' => 'pesapal', 'status' => 'confirmed', 'amount_minor' => 2900000])
        ->and(Payouts::received($order))->toBe(2972500);

    app(Orders::class)->fulfil($seller, $order, null);
    app(Orders::class)->confirmReceipt($buyer, $order->fresh());

    $payout = Payout::sole();
    expect($payout->only(['user_id', 'gross_minor', 'commission_minor', 'amount_minor', 'status']))
        ->toBe(['user_id' => $seller->id, 'gross_minor' => 2900000, 'commission_minor' => 72500, 'amount_minor' => 2827500, 'status' => 'pending'])
        ->and(Invoice::where('kind', 'commission')->count())->toBe(0); // both parts were held
    Notification::assertSentTo($seller, PayoutUpdated::class, fn ($n) => $n->event === 'due');

    // Finance cannot send it before the seller gives a bank account.
    $finance = userWithRole(Role::FinanceOfficer);
    Livewire::actingAs($finance)->test(PayoutsScreen::class)->assertSee('No bank details yet')
        ->call('open', $payout->id, 'send')->set('sentReference', 'FT2612230001')->call('send')->assertHasErrors('sentReference');

    Livewire::actingAs($seller)->test(Money::class)->set('bank.account_name', 'Apex Mining Ltd')->set('bank.account_number', '9030012345678')
        ->set('bank.bank', 'Stanbic Bank Uganda')->set('bank.swift', 'sbicugkx')->call('saveBank')->assertHasNoErrors()->assertSee('…5678');
    expect($seller->fresh()->payout_details)->not->toContain('9030012345678'); // encrypted

    Livewire::actingAs($finance)->test(PayoutsScreen::class)->assertSee('9030012345678')
        ->call('open', $payout->id, 'send')->set('sentReference', 'FT2612230001')->call('send')->assertHasNoErrors();
    expect($payout->fresh())->status->toBe('sent')->sent_reference->toBe('FT2612230001')->bank->toMatchArray(['swift' => 'SBICUGKX'])
        ->and(AuditLog::where('action', 'payout.sent')->exists())->toBeTrue();
    Notification::assertSentTo($seller, PayoutUpdated::class, fn ($n) => $n->event === 'sent');

    // Someone without payouts.send sees the list but not the bank details, and cannot send.
    $payout2 = Payout::create(['payable_type' => $order->getMorphClass(), 'payable_id' => $order->id, 'user_id' => $seller->id, 'currency' => 'USD',
        'gross_minor' => 100, 'amount_minor' => 100, 'status' => 'pending', 'due_at' => now()->addDay()]);
    $viewer = userWithRole(Role::Client);
    $viewer->givePermissionTo('finance.view');
    Livewire::actingAs($viewer)->test(PayoutsScreen::class)->assertSee($payout2->reference)->assertDontSee('9030012345678')
        ->assertDontSee('Record sent')->call('open', $payout2->id, 'send')->assertForbidden();
});

it('refunds the buyer instead of paying the seller when a dispute ends in a refund', function () {
    Notification::fake();
    commissionOn();
    onlineOn();
    [$order, $buyer, $seller] = agreedTrade();
    $payment = paidOnline($order, $buyer);
    app(Orders::class)->dispute($buyer, $order->fresh(), 'The ore delivered is not the grade agreed in the terms.');
    app(Orders::class)->resolve(userWithRole(Role::Staff), $order->fresh(), 'refunded', 'Assay shows 0.4% Cu against 2% agreed.');

    expect(Payout::count())->toBe(0);
    $issues = app(Reconciliation::class)->differences()->pluck('issue')->all();
    expect($issues)->toContain('held_refund');

    $finance = userWithRole(Role::FinanceOfficer);
    Livewire::actingAs($finance)->test(OrderRecord::class, ['order' => $order])->call('startRefund', $payment->id)
        ->set('refundNote', 'Dispute settled with a full refund.')->call('refund')->assertHasNoErrors();
    expect($payment->fresh()->refund_requested_at)->not->toBeNull()
        ->and(app(Reconciliation::class)->differences()->pluck('issue')->all())->not->toContain('held_refund');
    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/RefundRequest') && $r['confirmation_code'] === 'CONF-'.$payment->id && $r['amount'] === 29000);
});

it('voids commission invoices when the order is refunded, if Settings say commission is refunded', function () {
    commissionOn(['commission.due' => 'paid']);
    [$order, $buyer, $seller] = agreedTrade();
    $orders = app(Orders::class);
    $orders->setPaymentDetails($seller, $order, 'Stanbic 9030012345678');
    $orders->recordPayment($buyer, $order->fresh(), ['paid_on' => today()->toDateString(), 'reference' => 'TT-1'], [tradeProof()]);
    $orders->confirmPayment($seller, $order->fresh());
    $invoice = Invoice::where('kind', 'commission')->sole();

    $orders->dispute($buyer, $order->fresh(), 'The ore delivered is not the grade agreed in the terms.');
    $orders->resolve(userWithRole(Role::Staff), $order->fresh(), 'refunded', 'The seller paid the buyer back in full.');

    expect($invoice->fresh()->status)->toBe('void')->and($order->fresh()->commission)->toHaveKey('reversed');
});

it('lists commission it could not invoice', function () {
    commissionOn();
    app(Settings::class)->save(['invoices.enabled' => false]);
    [$order, $buyer, $seller] = agreedTrade();
    $orders = app(Orders::class);
    $orders->setPaymentDetails($seller, $order, 'Stanbic 9030012345678');
    $orders->recordPayment($buyer, $order->fresh(), ['paid_on' => today()->toDateString(), 'reference' => 'TT-1'], [tradeProof()]);
    $orders->confirmPayment($seller, $order->fresh());
    $orders->fulfil($seller, $order->fresh(), null);
    $orders->confirmReceipt($buyer, $order->fresh());

    expect(app(Reconciliation::class)->differences()->pluck('issue')->all())->toContain('commission_uninvoiced');
});

it('never charges commission or takes online payment on a mine or claim', function () {
    commissionOn();
    onlineOn();
    [$order, $buyer] = agreedTrade();
    $order->listing->forceFill(['listing_type_id' => ListingType::where('slug', 'claim-or-property')->value('id')])->save();
    $order = $order->fresh();

    expect(Commission::tradeOf($order))->toBeNull()
        ->and(app(Commission::class)->preview($order, 100000))->toBeNull()
        ->and(app(OnlinePayments::class)->canPayOrder($buyer, $order))->toBeFalse();
});

it('uses a provider\'s own rate for their service orders, and keeps every rate inside the range', function () {
    commissionOn(['commission.rate_services' => 10]);
    $profile = liveProfile();
    $admin = userWithRole(Role::Admin);

    Livewire::actingAs($admin)->test(CommissionRates::class)->set('scope', 'provider')->set('provider', (string) $profile->user_id)->set('rate', '12')->call('add')->assertHasErrors('rate')
        ->set('rate', '7.5')->set('note', 'Launch partner')->call('add')->assertHasNoErrors()->assertSee('7.5%');

    $client = userWithRole(Role::Client);
    $order = app(ServiceOrders::class)->hire($client, $profile, 'Map the Kilembe extension', str_repeat('Geological mapping of the western extension. ', 2));
    app(ServiceOrders::class)->accept($profile->owner, $order, 400000, 'USD', null);
    expect($order->fresh()->commission)->toMatchArray(['trade' => 'services', 'rate' => 7.5, 'source' => 'provider', 'minor' => 30000]);

    // Settings refuse a default outside the range.
    Livewire::actingAs($admin)->test(SettingsScreen::class, ['group' => 'commission'])->set('values.rate_ore', '12')->call('save')->assertHasErrors('values.rate_ore');
});
