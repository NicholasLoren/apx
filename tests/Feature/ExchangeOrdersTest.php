<?php

use App\Enums\KycStatus;
use App\Enums\ListingStatus;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Livewire\Dashboard\OrderRecord;
use App\Livewire\Dashboard\Orders as OrdersList;
use App\Livewire\Dashboard\Saved;
use App\Livewire\Exchange\SaveOffer;
use App\Livewire\Exchange\StartOrder;
use App\Models\KycCheck;
use App\Models\Order;
use App\Notifications\LargeOrderAlert;
use App\Notifications\OfferAlert;
use App\Notifications\OrderUpdated;
use App\Support\Dashboard\Queues;
use App\Support\Exchange\Orders;
use App\Support\Exchange\Reputation;
use App\Support\Finance\Reconciliation;
use App\Support\Identity\Levels;
use App\Support\Lists\Lists;
use App\Support\Marketplace\Listings;
use App\Support\PersonalData;
use App\Support\Reports\Reports;
use App\Support\Settings\Settings;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function orders(): Orders
{
    return app(Orders::class);
}

/** An order for 10 t at the asking price, placed by a new client. */
function placedOrder(array $terms = []): array
{
    $offer = exchangeOffer();
    $buyer = userWithRole(Role::Client);
    $order = orders()->start($buyer, $offer, $terms + ['quantity' => '10', 'price' => '2900', 'payment_method' => 'bank-transfer', 'handover' => 'inspection', 'inspection_days' => '3']);

    return [$order->fresh(), $buyer, $offer->owner, $offer];
}

function agreedOrder(): array
{
    [$order, $buyer, $seller, $offer] = placedOrder();
    orders()->accept($seller, $order, $order->currentProposal()->id);

    return [$order->fresh(), $buyer, $seller, $offer->fresh()];
}

function proof(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('transfer.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
}

/** Agreed, paid by bank transfer and confirmed by the seller: ready for handover. */
function paidOrder(): array
{
    [$order, $buyer, $seller, $offer] = agreedOrder();
    orders()->setPaymentDetails($seller, $order, "Ruwenzori Ores Ltd\nStanbic Bank Uganda, Kasese branch\nAccount 9030012345678");
    orders()->recordPayment($buyer, $order->fresh(), ['paid_on' => now()->toDateString(), 'reference' => 'FT2612180042'], [proof()]);
    orders()->confirmPayment($seller, $order->fresh());

    return [$order->fresh(), $buyer, $seller, $offer->fresh()];
}

test('a buyer places an order from the offer page and the seller is told', function () {
    Notification::fake();
    $offer = exchangeOffer();
    $buyer = userWithRole(Role::Client);

    Livewire::actingAs($buyer)->test(StartOrder::class, ['listing' => $offer])
        ->assertSet('quantity', '5')->assertSet('paymentMethod', 'bank-transfer')
        ->set('quantity', '12')->set('price', '2800')->set('note', 'Can you load on Tuesday?')
        ->call('place')->assertHasNoErrors()->assertRedirect();

    $order = Order::sole();
    expect($order->status)->toBe(OrderStatus::PendingConfirmation)
        ->and($order->reference)->toStartWith('APX-')
        ->and($order->currentProposal()->quantity)->toEqual(12.0)
        ->and($order->currentProposal()->price_minor)->toBe(280000)
        ->and($order->messages()->where('system', false)->value('body'))->toBe('Can you load on Tuesday?');
    Notification::assertSentTo($offer->owner, OrderUpdated::class, fn ($n) => $n->event === 'placed');
    Notification::assertNotSentTo($buyer, OrderUpdated::class);
});

test('orders must stay within the seller\'s terms', function () {
    $offer = exchangeOffer(attrs: ['negotiable' => false]);
    $buyer = userWithRole(Role::Client);
    $terms = ['quantity' => '10', 'payment_method' => 'bank-transfer', 'handover' => 'collection', 'inspection_days' => '0'];

    foreach ([
        ['quantity' => '2'], ['quantity' => '41'], ['payment_method' => 'letter-of-credit'], ['handover' => 'delivery'], ['inspection_days' => '31'],
    ] as $bad) {
        expect(fn () => orders()->start($buyer, $offer, $bad + $terms))->toThrow(ValidationException::class);
    }

    // A fixed price is the seller's price, whatever the buyer sends.
    $order = orders()->start($buyer, $offer, ['price' => '1'] + $terms);
    expect($order->currentProposal()->price_minor)->toBe(290000);
});

test('sellers cannot order their own offer, nor anyone a paused one, nor a blocked buyer', function () {
    $offer = exchangeOffer();
    $buyer = userWithRole(Role::Client);
    $terms = ['quantity' => '10', 'payment_method' => 'bank-transfer', 'handover' => 'collection'];

    expect(fn () => orders()->start($offer->owner, $offer, $terms))->toThrow(ValidationException::class);

    orders()->block($offer->owner, $buyer);
    expect(fn () => orders()->start($buyer, $offer, $terms))->toThrow(ValidationException::class);
    orders()->block($offer->owner, $buyer, false);

    $offer->forceFill(['paused_at' => now()])->save();
    expect(fn () => orders()->start($buyer, $offer->fresh(), $terms))->toThrow(ValidationException::class);

    $guestLike = userWithRole(Role::Analyst); // no orders.create grant by default
    $offer->forceFill(['paused_at' => null])->save();
    expect($guestLike->can('orders.create'))->toBeFalse()
        ->and(fn () => orders()->start($guestLike, $offer->fresh(), $terms))->toThrow(AuthorizationException::class);
});

test('a counteroffer replaces the terms and only the other side can accept; accepting sets stock aside', function () {
    Notification::fake();
    [$order, $buyer, $seller, $offer] = placedOrder();

    $counter = orders()->propose($seller, $order, ['quantity' => '20', 'price' => '2950', 'payment_method' => 'card', 'handover' => 'inspection', 'inspection_days' => '5']);
    Notification::assertSentTo($buyer, OrderUpdated::class, fn ($n) => $n->event === 'proposed');

    expect(fn () => orders()->accept($seller, $order, $counter->id))->toThrow(ValidationException::class)
        ->and(fn () => orders()->accept($buyer, $order, $order->proposals()->oldest('id')->value('id')))->toThrow(ValidationException::class);

    orders()->accept($buyer, $order, $counter->id);
    $order->refresh();

    expect($order->status)->toBe(OrderStatus::AwaitingPayment)
        ->and($order->total_minor)->toBe(5900000)
        ->and($order->payment_method)->toBe('card')
        ->and($order->pay_by->isSameDay(now()->addDays(5)))->toBeTrue()
        ->and($offer->fresh()->quantity)->toEqual(80.0)
        ->and($order->messages()->where('system', true)->reorder('id', 'desc')->value('body'))->toContain('records the payment with proof');

    expect(fn () => orders()->propose($buyer, $order, ['quantity' => '5', 'payment_method' => 'card', 'handover' => 'inspection']))->toThrow(ValidationException::class);
});

test('accepting more than is left is refused', function () {
    [$order, $buyer, $seller, $offer] = placedOrder(['quantity' => '30']);
    $offer->forceFill(['quantity' => 25])->save();

    expect(fn () => orders()->accept($seller, $order, $order->currentProposal()->id))->toThrow(ValidationException::class);
    expect($order->fresh()->status)->toBe(OrderStatus::PendingConfirmation);
});

test('cancelling an agreed order needs a reason and puts the stock back', function () {
    [$order, $buyer, $seller, $offer] = agreedOrder();
    expect($offer->quantity)->toEqual(90.0);

    expect(fn () => orders()->cancel($buyer, $order, ''))->toThrow(ValidationException::class);
    orders()->cancel($buyer, $order, 'Our plant is down for repairs.');

    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($offer->fresh()->quantity)->toEqual(100.0);
});

test('handover, inspection, confirmation and ratings feed the seller\'s record', function () {
    Storage::fake('local');
    [$order, $buyer, $seller] = paidOrder();

    expect(fn () => orders()->fulfil($buyer, $order, null))->toThrow(AuthorizationException::class);
    orders()->fulfil($seller, $order, 'Waybill attached.', [UploadedFile::fake()->createWithContent('waybill.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF")]);
    $order->refresh();
    expect($order->status)->toBe(OrderStatus::UnderInspection)
        ->and($order->inspection_ends_at->isSameDay(now()->addDays(3)))->toBeTrue()
        ->and($order->messages()->where('user_id', $seller->id)->sole()->getMedia('files'))->toHaveCount(1);

    expect(fn () => orders()->rate($buyer, $order, 5, null))->toThrow(ValidationException::class);
    orders()->confirmReceipt($buyer, $order);
    expect($order->fresh()->status)->toBe(OrderStatus::Completed);

    orders()->rate($buyer, $order->fresh(), 4, 'Good grade, as described.');
    expect(fn () => orders()->rate($buyer, $order->fresh(), 5, null))->toThrow(ValidationException::class);

    $record = Reputation::for($seller);
    expect($record['completed'])->toBe(1)->and($record['rate'])->toBe(100)->and($record['stars'])->toBe(4.0)->and($record['ratings'])->toBe(1);
});

test('orders complete on their own when the inspection time passes', function () {
    Storage::fake('local');
    [$order, $buyer, $seller] = paidOrder();
    orders()->fulfil($seller, $order, null);

    $this->artisan('apx:orders:complete-inspected')->assertSuccessful();
    expect($order->fresh()->status)->toBe(OrderStatus::UnderInspection);

    $this->travel(4)->days();
    $this->artisan('apx:orders:complete-inspected')->assertSuccessful();
    expect($order->fresh()->status)->toBe(OrderStatus::Completed);
});

test('a dispute goes to the team, and only staff who are not a party settle it', function () {
    Notification::fake();
    Storage::fake('local');
    [$order, $buyer, $seller, $offer] = paidOrder();
    $staff = userWithRole(Role::Staff);
    orders()->fulfil($seller, $order, null);

    expect(fn () => orders()->dispute($buyer, $order->fresh(), 'Too short'))->toThrow(ValidationException::class);
    orders()->dispute($buyer, $order->fresh(), 'The copper grade is far below the assay on the offer.');
    Notification::assertSentTo($staff, OrderUpdated::class, fn ($n) => $n->event === 'disputed' && $n->forTeam);

    // A dispute stops the clock.
    $this->travel(10)->days();
    orders()->completeInspected();
    expect($order->fresh()->status)->toBe(OrderStatus::Disputed);

    expect(fn () => orders()->resolve($seller, $order->fresh(), 'completed', 'Mine.'))->toThrow(AuthorizationException::class);
    orders()->resolve($staff, $order->fresh(), 'refunded', 'Assay confirmed a lower grade; the seller refunded the buyer in full.');
    expect($order->fresh()->status)->toBe(OrderStatus::Refunded)
        ->and($order->fresh()->resolved_by)->toBe($staff->id)
        ->and($order->latestPayment()->status)->toBe('refunded')
        ->and($offer->fresh()->quantity)->toEqual(100.0);
});

test('chat messages notify once per burst, flag contact details, and can be reported', function () {
    Notification::fake();
    [$order, $buyer, $seller] = placedOrder();

    orders()->post($buyer, $order, 'Hello, is the ore bagged?');
    orders()->post($buyer, $order, 'Call me on +256 772 123456 or pay to my account direct');
    Notification::assertSentToTimes($seller, OrderUpdated::class, 2); // placed + first message only

    $flagged = $order->messages()->reorder('id', 'desc')->first();
    expect($flagged->flags)->toContain('phone');

    orders()->report($seller, $flagged, 'Asking to pay off the platform.');
    expect($flagged->fresh()->reported_at)->not->toBeNull()->and($flagged->fresh()->reported_by)->toBe($seller->id);

    $stranger = userWithRole(Role::Client);
    expect(fn () => orders()->post($stranger, $order, 'Hi'))->toThrow(AuthorizationException::class);
});

test('only the parties and staff see an order', function () {
    [$order, $buyer, $seller] = placedOrder();
    $stranger = userWithRole(Role::Client);
    $staff = userWithRole(Role::Staff);

    $this->actingAs($buyer)->get(route('dashboard.orders.show', $order))->assertOk()->assertSee($order->reference)->assertSee('Terms on the table');
    $this->actingAs($seller)->get(route('dashboard.orders.show', $order))->assertOk()->assertSee('Accept these terms');
    $this->actingAs($staff)->get(route('dashboard.orders.show', $order))->assertOk();
    $this->actingAs($stranger)->get(route('dashboard.orders.show', $order))->assertForbidden();

    $this->actingAs($stranger)->get(route('dashboard.orders'))->assertOk()->assertDontSee($order->reference);
    $this->actingAs($buyer)->get(route('dashboard.orders'))->assertOk()->assertSee($order->reference)->assertSee('My trades');
    $this->actingAs($staff)->get(route('dashboard.orders'))->assertOk()->assertSee($order->reference)->assertSee('Disputed');
});

test('chat files download only for those who see the order', function () {
    Storage::fake('local');
    [$order, $buyer, $seller] = placedOrder();
    $message = orders()->post($buyer, $order, 'Our assay.', [UploadedFile::fake()->image('assay.jpg')]);
    $uuid = $message->getFirstMedia('files')->uuid;

    $this->actingAs($seller)->get(route('dashboard.orders.file', [$order, $uuid]))->assertOk();
    $this->actingAs(userWithRole(Role::Client))->get(route('dashboard.orders.file', [$order, $uuid]))->assertNotFound();
});

test('the order page runs the whole flow', function () {
    Storage::fake('local');
    [$order, $buyer, $seller] = placedOrder();

    Livewire::actingAs($seller)->test(OrderRecord::class, ['order' => $order])
        ->set('body', 'Ready when you are.')->call('send')->assertHasNoErrors()
        ->call('accept', $order->currentProposal()->id)->assertHasNoErrors()
        ->set('paymentDetails', "Ruwenzori Ores Ltd\nStanbic Bank, account 9030012345678")->call('savePaymentDetails')->assertHasNoErrors();

    Livewire::actingAs($buyer)->test(OrderRecord::class, ['order' => $order])
        ->assertSee('Stanbic Bank, account 9030012345678')
        ->set('paymentReference', 'FT2612180042')->set('proofFiles', [proof()])->call('recordPayment')->assertHasNoErrors();

    Livewire::actingAs($seller)->test(OrderRecord::class, ['order' => $order])
        ->assertSee('FT2612180042')->assertSee('The money has arrived')
        ->call('confirmPayment')->assertHasNoErrors()
        ->call('fulfil')->assertHasNoErrors();

    Livewire::actingAs($buyer)->test(OrderRecord::class, ['order' => $order])
        ->assertSee('Ready when you are.')
        ->call('confirmReceipt')
        ->set('stars', 5)->call('rate')->assertHasNoErrors()
        ->assertSee('You gave 5 stars');

    expect($order->fresh()->status)->toBe(OrderStatus::Completed);
    $this->actingAs($buyer)->get(route('dashboard.orders.agreement', $order))->assertOk()->assertSee('Order agreement')->assertSee('29,000');
});

test('unread messages count in the menu and clear on opening the order', function () {
    [$order, $buyer, $seller] = placedOrder();
    $this->travel(1)->seconds(); // timestamps are to the second
    orders()->post($seller, $order, 'Yes, it is bagged.');

    expect(Queues::counts($buyer)['orders'] ?? 0)->toBe(1);
    Livewire::actingAs($buyer)->test(OrderRecord::class, ['order' => $order]);
    $this->travel(1)->seconds();
    expect(Queues::counts($buyer)['orders'] ?? 0)->toBe(0);

    Livewire::actingAs($buyer)->test(OrdersList::class)->assertSee($order->reference);
});

test('erasing an account cancels open orders but keeps the chat as the trail of the trade', function () {
    [$order, $buyer, $seller, $offer] = agreedOrder();
    orders()->post($buyer, $order, 'My phone is 0772 123456.');

    $export = app(PersonalData::class)->export($buyer);
    expect($export['orders'])->toHaveCount(1)->and($export['order_messages'][0]['body'])->toContain('0772');

    app(PersonalData::class)->erase($buyer);
    $order->refresh();

    expect($order->status)->toBe(OrderStatus::Cancelled)
        ->and($order->buyer_id)->toBeNull()
        ->and($offer->fresh()->quantity)->toEqual(100.0)
        ->and($order->messages()->where('party', 'buyer')->value('body'))->toBe('My phone is 0772 123456.');
    $this->actingAs($seller)->get(route('dashboard.orders.show', $order))->assertOk()->assertSee('Deleted account (buyer)')->assertSee('0772 123456');
});

test('the seller gives payment details, and changing them warns the buyer', function () {
    Notification::fake();
    [$order, $buyer, $seller] = agreedOrder();

    expect(fn () => orders()->setPaymentDetails($buyer, $order, 'Pay me instead, account 123456789'))->toThrow(AuthorizationException::class)
        ->and(fn () => orders()->setPaymentDetails($seller, $order, 'short'))->toThrow(ValidationException::class);

    orders()->setPaymentDetails($seller, $order, 'Stanbic Bank, account 9030012345678');
    Notification::assertSentTo($buyer, OrderUpdated::class, fn ($n) => $n->event === 'payment_details');

    orders()->setPaymentDetails($seller, $order->fresh(), 'Equity Bank, account 1000200030004');
    Notification::assertSentTo($buyer, OrderUpdated::class, fn ($n) => $n->event === 'payment_details_changed');
    expect($order->messages()->reorder('id', 'desc')->value('body'))->toStartWith('Warning:')->toContain('1000200030004');
});

test('a payment needs the seller\'s details, a reference, a real date and proof', function () {
    Storage::fake('local');
    [$order, $buyer, $seller] = agreedOrder();
    $paid = ['paid_on' => now()->toDateString(), 'reference' => 'FT2612180042'];

    expect(fn () => orders()->recordPayment($buyer, $order, $paid, [proof()]))->toThrow(ValidationException::class); // no details yet
    orders()->setPaymentDetails($seller, $order, 'Stanbic Bank, account 9030012345678');
    $order->refresh();

    foreach ([[['reference' => ''] + $paid, [proof()]], [['paid_on' => now()->addDay()->toDateString()] + $paid, [proof()]], [['paid_on' => ''] + $paid, [proof()]], [$paid, []]] as [$data, $files]) {
        expect(fn () => orders()->recordPayment($buyer, $order, $data, $files))->toThrow(ValidationException::class);
    }
    expect(fn () => orders()->recordPayment($seller, $order, $paid, [proof()]))->toThrow(AuthorizationException::class);

    $payment = orders()->recordPayment($buyer, $order, $paid, [proof()]);
    expect($payment->amount_minor)->toBe(2900000)->and($payment->status)->toBe('sent')->and($payment->getMedia('proof'))->toHaveCount(1)
        ->and($order->fresh()->status)->toBe(OrderStatus::PaymentProcessing);

    // Money may have moved: no more cancelling, and no handover before the seller confirms.
    expect(fn () => orders()->cancel($buyer, $order->fresh(), 'Changed my mind about it'))->toThrow(ValidationException::class)
        ->and(fn () => orders()->fulfil($seller, $order->fresh(), null))->toThrow(ValidationException::class);

    // Proof downloads for the parties only.
    $uuid = $payment->getFirstMedia('proof')->uuid;
    $this->actingAs($seller)->get(route('dashboard.orders.file', [$order, $uuid]))->assertOk();
    $this->actingAs(userWithRole(Role::Client))->get(route('dashboard.orders.file', [$order, $uuid]))->assertNotFound();
});

test('a payment the seller has not received sends the order back to awaiting payment', function () {
    Storage::fake('local');
    [$order, $buyer, $seller] = agreedOrder();
    orders()->setPaymentDetails($seller, $order, 'Stanbic Bank, account 9030012345678');
    orders()->recordPayment($buyer, $order->fresh(), ['paid_on' => now()->toDateString(), 'reference' => 'FT1'], [proof()]);

    expect(fn () => orders()->paymentNotReceived($seller, $order->fresh(), 'No'))->toThrow(ValidationException::class);
    orders()->paymentNotReceived($seller, $order->fresh(), 'Nothing on our statement for FT1 as of today.');

    expect($order->fresh()->status)->toBe(OrderStatus::AwaitingPayment)
        ->and($order->latestPayment()->status)->toBe('not_received');

    orders()->recordPayment($buyer, $order->fresh(), ['paid_on' => now()->toDateString(), 'reference' => 'FT2'], [proof()]);
    orders()->confirmPayment($seller, $order->fresh());
    expect($order->fresh()->status)->toBe(OrderStatus::AwaitingDelivery)->and($order->fresh()->paid_at)->not->toBeNull()
        ->and($order->payments()->pluck('status')->all())->toBe(['not_received', 'confirmed']);
});

test('closing an account after paying sends the order to the team instead of cancelling it', function () {
    Notification::fake();
    Storage::fake('local');
    [$order, $buyer, $seller] = paidOrder();
    $staff = userWithRole(Role::Staff);

    app(PersonalData::class)->erase($seller);

    expect($order->fresh()->status)->toBe(OrderStatus::Disputed)
        ->and($order->payments()->count())->toBe(1);
    Notification::assertSentTo($staff, OrderUpdated::class, fn ($n) => $n->event === 'disputed');
});

test('mobile money is not a payment method', function () {
    expect(Lists::names('payment-methods'))->toBe(['bank-transfer' => 'Bank transfer', 'card' => 'Card', 'letter-of-credit' => 'Letter of credit']);
});

test('buyers are reminded before the pay-by date, and both sides told once it passes', function () {
    Notification::fake();
    [$order, $buyer, $seller] = agreedOrder();

    // No payment details yet: nothing to remind about.
    $this->travel(5)->days();
    $this->artisan('apx:orders:payment-reminders')->assertSuccessful();
    Notification::assertNotSentTo($buyer, OrderUpdated::class, fn ($n) => str_starts_with($n->event, 'payment_'));
    $this->travelBack();

    orders()->setPaymentDetails($seller, $order, 'Stanbic Bank, account 9030012345678');
    $this->travelTo(now()->addDays(4)->addHours(2));
    $this->artisan('apx:orders:payment-reminders')->assertSuccessful();
    $this->artisan('apx:orders:payment-reminders')->assertSuccessful();
    Notification::assertSentToTimes($buyer, OrderUpdated::class, 3); // agreed, payment details, one reminder
    Notification::assertSentTo($buyer, OrderUpdated::class, fn ($n) => $n->event === 'payment_due');

    $this->travel(1)->days();
    $this->artisan('apx:orders:payment-reminders')->assertSuccessful();
    $this->artisan('apx:orders:payment-reminders')->assertSuccessful();
    Notification::assertSentTo($seller, OrderUpdated::class, fn ($n) => $n->event === 'payment_overdue');
    expect($order->messages()->where('system', true)->where('body', 'like', '%has passed%')->count())->toBe(1);
});

test('reconciliation lists unconfirmed and mismatched payments until finance resolves them; people see their own money (FR-84)', function () {
    [$order, $buyer, $seller] = paidOrder();
    $finance = userWithRole(Role::FinanceOfficer);
    $payment = $order->payments()->sole();

    // A confirmed payment that matches the total is not listed.
    expect(app(Reconciliation::class)->differences())->toBeEmpty();

    $payment->update(['amount_minor' => $order->total_minor - 100]);
    [$late] = agreedOrder();
    $late->payments()->create(['psp' => 'manual', 'method' => 'bank-transfer', 'amount_minor' => 1000, 'currency' => $late->currency, 'status' => 'sent', 'user_id' => $late->buyer_id])
        ->forceFill(['created_at' => now()->subDays(10)])->save();

    $rows = app(Reconciliation::class)->differences();
    expect($rows->pluck('issue')->sort()->values()->all())->toBe(['payment_amount', 'payment_unconfirmed']);

    $key = $order->getMorphClass().'#'.$order->id.'#payment_amount';
    Livewire::actingAs($finance)->test(App\Livewire\Dashboard\Reconciliation::class)
        ->assertSee('Confirmed payments differ from the order total')
        ->call('open', $key)->set('note', 'short')->call('resolve')->assertHasErrors('note')
        ->set('note', 'Buyer paid the bank charge separately; balance settled.')->call('resolve')->assertHasNoErrors();
    expect(app(Reconciliation::class)->differences()->pluck('issue')->all())->toBe(['payment_unconfirmed']);

    Livewire::actingAs($buyer)->test(App\Livewire\Dashboard\Reconciliation::class)->assertForbidden();
    $this->actingAs($buyer)->get(route('dashboard.money'))->assertOk()->assertSee($order->reference)->assertSee('Payments you made');
    $this->actingAs($seller)->get(route('dashboard.money'))->assertOk()->assertSee($order->reference);
});

test('verification levels name the badge, cap order values while checks are on, and flag large orders (FR-113)', function () {
    app(Settings::class)->save(['kyc.open' => true, 'exchange.limit_unverified' => 1000, 'exchange.alert_over' => 5000]);
    [$order, $buyer, $seller] = placedOrder(); // 10 t at 2,900 = 29,000 in the default currency
    expect(Levels::of($buyer))->toBeNull();

    // Neither side is verified: the order is over the limit.
    expect(fn () => orders()->accept($seller, $order, $order->currentProposal()->id))->toThrow(ValidationException::class, 'verify their identity');

    foreach ([$buyer, $seller] as $u) {
        KycCheck::create(['user_id' => $u->id, 'kind' => 'company', 'status' => KycStatus::Verified, 'legal_name' => $u->name, 'id_type' => 'passport',
            'address_type' => 'utility-bill', 'company_name' => 'Firm Ltd', 'registration_number' => '80020001', 'submitted_at' => now(), 'decided_at' => now()]);
        $u->forceFill(['identity_verified_at' => now()])->save();
    }
    expect(Levels::label($buyer->fresh()))->toBe('Verified business');

    Notification::fake();
    $admin = userWithRole(Role::Admin);
    orders()->accept($seller->fresh(), $order->fresh(), $order->currentProposal()->id);
    expect($order->fresh()->status)->toBe(OrderStatus::AwaitingPayment);
    Notification::assertSentTo($admin, LargeOrderAlert::class);
});

test('reports include the exchange: orders started, buyers and sellers, live offers and value by kind (FR-125)', function () {
    [$order, $buyer, $seller] = paidOrder();
    $order->forceFill(['status' => OrderStatus::Completed, 'completed_at' => now()])->save();
    $admin = userWithRole(Role::Admin);

    $report = app(Reports::class)->build('month', now()->startOfMonth()->toImmutable(), now()->toImmutable(), true);
    expect($report['rows']['orders_started']['total'])->toBe(1)->and($report['rows']['buyers']['total'])->toBe(1)->and($report['rows']['sellers']['total'])->toBe(1)
        ->and(collect($report['rows'])->keys()->contains(fn ($k) => str_starts_with($k, 'exchange_type_')))->toBeTrue()
        ->and($report['live'])->toHaveKey('Live exchange offers');
    Livewire::actingAs($admin)->test(App\Livewire\Dashboard\Reports::class)->assertSee('Buyers with an agreed order')->assertSee('Open exchange orders');
});

test('people save offers and follow sellers, and hear about new offers and lower prices (FR-77)', function () {
    Notification::fake();
    $offer = exchangeOffer();
    $buyer = userWithRole(Role::Client);

    Livewire::actingAs($buyer)->test(SaveOffer::class, ['listing' => $offer])
        ->call('toggleSave')->assertSee('Saved')->call('toggleFollow')->assertSee('Following the seller');

    $offer->update(['price_minor' => $offer->price_minor - 10000]);
    Notification::assertSentTo($buyer, OfferAlert::class, fn ($n) => $n->event === 'cheaper');

    $new = $offer->replicate(['slug', 'published_at']);
    $new->forceFill(['status' => ListingStatus::Pending, 'title' => 'Second copper lot from the same pit'])->save();
    app(Listings::class)->approve(userWithRole(Role::Staff), $new);
    Notification::assertSentTo($buyer, OfferAlert::class, fn ($n) => $n->event === 'new');

    $this->actingAs($buyer)->get(route('dashboard.saved'))->assertOk()->assertSee($offer->title)->assertSee($offer->owner->name);
    auth()->forgetGuards();
    $this->get(route('marketplace.show', $offer->slug))->assertSee('Sign in to save this offer');
});

test('people see only their own money, saved offers and followed sellers (NFR-02)', function () {
    [$order, $buyer, $seller] = paidOrder();
    $offer = exchangeOffer();
    Livewire::actingAs($buyer)->test(SaveOffer::class, ['listing' => $offer])->call('toggleSave')->call('toggleFollow');
    $other = userWithRole(Role::Client);

    $this->actingAs($other)->get(route('dashboard.money'))->assertOk()->assertDontSee($order->reference);
    $this->actingAs($other)->get(route('dashboard.saved'))->assertOk()->assertDontSee($offer->title)->assertDontSee($offer->owner->name);
    // Removing by id only touches your own rows.
    Livewire::actingAs($other)->test(Saved::class)->call('unsave', $offer->id)->call('unfollow', $offer->owner_id);
    expect(DB::table('saved_offers')->where('user_id', $buyer->id)->count())->toBe(1)
        ->and(DB::table('followed_sellers')->where('user_id', $buyer->id)->count())->toBe(1);

    $this->actingAs($other)->get(route('dashboard.reconciliation'))->assertForbidden();
    $this->actingAs($other)->get(route('dashboard.reports'))->assertForbidden();

    // An offer that is not live cannot be saved.
    $offer->forceFill(['status' => ListingStatus::Draft])->save();
    Livewire::actingAs($other)->test(SaveOffer::class, ['listing' => $offer])->assertNotFound();
});

test('buyers and sellers can send voice notes when admins allow them, and the chat refresh follows settings', function () {
    Storage::fake('local');
    [$order, $buyer, $seller] = placedOrder();
    $webm = "\x1A\x45\xDF\xA3\x9F\x42\x86\x81\x01\x42\xF7\x81\x01\x42\xF2\x81\x04\x42\xF3\x81\x08\x42\x82\x84webm\x42\x87\x81\x04\x42\x85\x81\x02".str_repeat("\0", 200);

    $page = Livewire::actingAs($buyer)->test(OrderRecord::class, ['order' => $order])
        ->assertSee('Voice note')->assertSeeHtml('wire:poll.5s.visible')
        ->set('voice', UploadedFile::fake()->createWithContent('voice-note.webm', $webm))->call('send')->assertHasNoErrors();
    $media = $order->messages()->reorder('id', 'desc')->first()->getFirstMedia('files');
    expect($media->getCustomProperty('voice'))->toBeTrue()->and($media->name)->toBe('Voice note');
    $page->assertSeeHtml('<audio controls preload="none"');
    $this->actingAs($seller)->get(route('dashboard.orders.file', [$order, $media->uuid]))->assertOk()->assertHeader('Content-Disposition', 'inline; filename="Voice note.webm"');

    Livewire::actingAs($buyer)->test(OrderRecord::class, ['order' => $order])
        ->set('voice', UploadedFile::fake()->createWithContent('voice-note.webm', 'not audio'))->call('send')->assertHasErrors('voice');

    app(Settings::class)->save(['exchange.voice_notes' => false, 'exchange.chat_refresh_seconds' => 15]);
    Livewire::actingAs($buyer)->test(OrderRecord::class, ['order' => $order])
        ->assertDontSee('Allow the microphone')->assertSeeHtml('wire:poll.15s.visible')
        ->set('voice', UploadedFile::fake()->createWithContent('voice-note.webm', $webm))->call('send')->assertHasErrors('voice');
});

test('the microphone is allowed for this site only on the dashboard, and only while voice notes are on', function () {
    $user = userWithRole(Role::Client);
    $this->get('/')->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
    $this->actingAs($user)->get('/dashboard')->assertHeader('Permissions-Policy', 'camera=(), microphone=(self), geolocation=(), payment=()');
    app(Settings::class)->save(['exchange.voice_notes' => false]);
    $this->actingAs($user)->get('/dashboard')->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
});
