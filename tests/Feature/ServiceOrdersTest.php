<?php

use App\Enums\ConsultationStatus;
use App\Enums\Role;
use App\Enums\ServiceOrderStatus as S;
use App\Livewire\Dashboard\ConsultationRecord;
use App\Livewire\Dashboard\NewServiceOrder;
use App\Livewire\Dashboard\PmWorkspace;
use App\Livewire\Dashboard\ServiceOrderRecord;
use App\Livewire\Dashboard\ServiceOrders as ServiceOrdersList;
use App\Models\AuditLog;
use App\Models\Consultation;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderMilestone;
use App\Models\ServicePackage;
use App\Models\User;
use App\Notifications\ServiceOrderUpdated;
use App\Support\PersonalData;
use App\Support\Work\ServiceOrders;
use Database\Seeders\ServicesSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function work(): ServiceOrders
{
    return app(ServiceOrders::class);
}

function customOrder(?User $client = null): ServiceOrder
{
    $client ??= userWithRole(Role::Client);

    return work()->orderCustom($client, 'Resource estimate for a tin licence', 'Ntungamo licence, 40 drill holes logged, we need a JORC-style estimate by March.');
}

function pdf(string $name = 'report.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
}

test('a client orders custom work; the team assigns, the expert accepts, delivers, and the client approves with a review', function () {
    Notification::fake();
    $client = userWithRole(Role::Client);
    $staff = userWithRole(Role::Staff);
    $expert = userWithRole(Role::Professional);

    Livewire::actingAs($client)->test(NewServiceOrder::class)
        ->set('title', 'Resource estimate for a tin licence')->set('requirements', 'Ntungamo licence, 40 drill holes logged, we need an estimate by March.')
        ->call('submit')->assertRedirect();
    $order = ServiceOrder::sole();
    expect($order->status)->toBe(S::Submitted)->and($order->reference)->toStartWith('SRV-');
    Notification::assertSentTo($staff, ServiceOrderUpdated::class, fn ($n) => $n->forTeam);

    Livewire::actingAs($staff)->test(ServiceOrderRecord::class, ['order' => $order])->set('assignee', (string) $expert->id)->call('assign')->assertHasNoErrors();
    expect($order->fresh()->status)->toBe(S::InReview)->and($order->fresh()->assignee_id)->toBe($expert->id);
    Notification::assertSentTo($expert, ServiceOrderUpdated::class, fn ($n) => $n->event === 'assigned');

    // The client cannot deliver or accept their own order.
    expect(fn () => work()->accept($client, $order->fresh(), 100, 'USD', null))->toThrow(AuthorizationException::class);

    Livewire::actingAs($expert)->test(ServiceOrderRecord::class, ['order' => $order])
        ->set('price', '4500')->set('currency', 'USD')->set('dueOn', now()->addDays(20)->toDateString())->call('accept')->assertHasNoErrors();
    $order->refresh();
    expect($order->status)->toBe(S::Active)->and($order->price_minor)->toBe(450000)->and($order->priceLabel())->toContain('4,500');

    Livewire::actingAs($expert)->test(ServiceOrderRecord::class, ['order' => $order])
        ->set('note', 'Draft estimate attached.')->set('deliveryFiles', [pdf()])->call('deliver')->assertHasNoErrors();
    expect($order->fresh()->status)->toBe(S::Delivered);

    // Revision loop is counted.
    Livewire::actingAs($client)->test(ServiceOrderRecord::class, ['order' => $order])
        ->set('comments', 'Please add the grade-tonnage curve.')->call('revise')->assertHasNoErrors();
    expect($order->fresh()->status)->toBe(S::InRevision)->and($order->fresh()->revisions)->toBe(1);
    work()->deliver($expert, $order->fresh(), 'Added the curve.', [pdf('v2.pdf')]);

    // Approval needs a rating and feedback.
    Livewire::actingAs($client)->test(ServiceOrderRecord::class, ['order' => $order])->call('approve')->assertHasErrors('rating');
    Livewire::actingAs($client)->test(ServiceOrderRecord::class, ['order' => $order])
        ->set('rating', 5)->set('feedback', 'Clear, on time and well explained.')->call('approve')->assertHasNoErrors();
    $order->refresh();
    expect($order->status)->toBe(S::Approved)->and($order->review->rating)->toBe(5)->and($order->review->public_consent)->toBeFalse();

    work()->close($expert, $order);
    expect($order->fresh()->status)->toBe(S::Closed);

    // The delivery files are private to the parties and the team.
    $file = $order->latestDelivery()->getFirstMedia('files');
    $this->actingAs($client)->get(route('dashboard.service-orders.file', [$order, $file->uuid]))->assertOk();
    $this->actingAs(userWithRole(Role::Client))->get(route('dashboard.service-orders.file', [$order, $file->uuid]))->assertNotFound();
});

test('staff convert a qualified consultation into an order for its client', function () {
    Notification::fake();
    $client = userWithRole(Role::Client);
    $staff = userWithRole(Role::Staff);
    $c = Consultation::create(['user_id' => $client->id, 'name' => $client->name, 'email' => $client->email, 'service' => 'geology', 'details' => 'Sampling at Kilembe', 'source' => 'test']);

    expect(fn () => work()->convert($staff, $c, ['type' => 'custom', 'title' => 'Sampling at Kilembe', 'requirements' => '']))->toThrow(ValidationException::class);
    $c->forceFill(['status' => ConsultationStatus::Qualified])->save();

    Livewire::actingAs($staff)->test(ConsultationRecord::class, ['consultation' => $c])
        ->set('orderType', 'custom')->set('orderTitle', 'Sampling at Kilembe')->call('convert')->assertRedirect();

    $order = ServiceOrder::sole();
    expect($order->client_id)->toBe($client->id)->and($order->consultation_id)->toBe($c->id)->and($order->status)->toBe(S::InReview)
        ->and($c->fresh()->service_order_id)->toBe($order->id);
    Notification::assertSentTo($client, ServiceOrderUpdated::class, fn ($n) => $n->event === 'opened');
    expect(fn () => work()->convert($staff, $c->fresh(), ['type' => 'custom', 'title' => 'Again', 'requirements' => '']))->toThrow(ValidationException::class);

    // A guest's consultation needs an account first.
    $guest = Consultation::create(['name' => 'Okello', 'email' => 'okello@example.com', 'service' => 'geology', 'details' => 'Licence help', 'source' => 'test']);
    $guest->forceFill(['status' => ConsultationStatus::Qualified])->save();
    expect(fn () => work()->convert($staff, $guest, ['type' => 'custom', 'title' => 'Licence help', 'requirements' => '']))->toThrow(ValidationException::class);
});

test('a client orders a package from the services page', function () {
    $this->seed(ServicesSeeder::class);
    $package = ServicePackage::with('service')->first();
    $client = userWithRole(Role::Client);

    $this->get(route('services.show', $package->service->slug))->assertSee(route('dashboard.service-orders.create', ['package' => $package->id]));
    Livewire::actingAs($client)->withQueryParams(['package' => $package->id])->test(NewServiceOrder::class)
        ->assertSee($package->title)->set('requirements', 'Kasese site, three licences, start in February please.')->call('submit')->assertRedirect();

    $order = ServiceOrder::sole();
    expect($order->type)->toBe('package')->and($order->service_package_id)->toBe($package->id)->and($order->price_minor)->toBeNull();
})->skip(fn () => ! class_exists(ServicesSeeder::class), 'no services seeder');

test('who may cancel, and when', function () {
    $client = userWithRole(Role::Client);
    $staff = userWithRole(Role::Staff);
    $expert = userWithRole(Role::Professional);

    $a = customOrder($client);
    work()->cancel($client, $a, null);
    expect($a->fresh()->status)->toBe(S::Cancelled);

    $b = customOrder($client);
    work()->assign($staff, $b, $expert);
    work()->accept($expert, $b->fresh(), null, null, null);
    expect(fn () => work()->cancel($client, $b->fresh(), null))->toThrow(ValidationException::class);
    expect(fn () => work()->cancel($staff, $b->fresh(), 'short'))->toThrow(ValidationException::class);
    work()->cancel($staff, $b->fresh(), 'The client asked us to stop after a phone call.');
    expect($b->fresh()->status)->toBe(S::Cancelled)->and($b->fresh()->cancel_reason)->toContain('phone call');
});

test('people see only their own service orders; the team sees all', function () {
    $client = userWithRole(Role::Client);
    $other = userWithRole(Role::Client);
    $staff = userWithRole(Role::Staff);
    $order = customOrder($client);

    $this->actingAs($client)->get(route('dashboard.service-orders'))->assertOk()->assertSee($order->reference)->assertSee('My service orders');
    $this->actingAs($other)->get(route('dashboard.service-orders'))->assertOk()->assertDontSee($order->reference);
    $this->actingAs($other)->get(route('dashboard.service-orders.show', $order))->assertForbidden();
    Livewire::actingAs($staff)->test(ServiceOrdersList::class)->set('show', 'unassigned')->assertSee($order->reference);
    expect(fn () => work()->post($other, $order, 'hello'))->toThrow(AuthorizationException::class);
});

test('erasing a client cancels their open requests and exports their orders', function () {
    $client = userWithRole(Role::Client);
    $order = customOrder($client);

    expect(app(PersonalData::class)->export($client)['service_orders'])->toHaveCount(1);
    app(PersonalData::class)->erase($client);
    expect($order->fresh()->status)->toBe(S::Cancelled)->and($order->fresh()->client_id)->toBeNull();
});

test('a party disputes a started order with files; a resolver who is not a party settles it and the order closes afterwards (FR-72)', function () {
    Notification::fake();
    $order = customOrder();
    $staff = userWithRole(Role::Staff);
    $expert = userWithRole(Role::Professional);
    work()->assign($staff, $order, $expert);
    work()->accept($expert, $order->fresh(), 100000, 'USD', null);

    Livewire::actingAs($order->client)->test(ServiceOrderRecord::class, ['order' => $order])
        ->set('disputeReason', 'short')->call('dispute')->assertHasErrors('disputeReason')
        ->set('disputeReason', 'The site visit never happened but the report claims it did.')->set('disputeFiles', [pdf('photos.pdf')])
        ->call('dispute')->assertHasNoErrors();
    $order->refresh();
    expect($order->disputeOpen())->toBeTrue()->and($order->events()->where('kind', 'dispute')->first()->getMedia('files'))->toHaveCount(1);
    Notification::assertSentTo($expert, ServiceOrderUpdated::class, fn ($n) => $n->event === 'disputed');

    // The expert cannot settle it; a team member who is not a party can.
    expect(fn () => work()->settleDispute($expert, $order, 'none', null, 'I did the work as agreed and the report is right.'))->toThrow(AuthorizationException::class);
    $resolver = userWithRole(Role::Admin);
    Livewire::actingAs($resolver)->test(ServiceOrderRecord::class, ['order' => $order])
        ->set('outcome', 'part-refund')->set('refund', '400')->set('decision', 'The visit was not made; the desk review part was delivered.')
        ->call('settle')->assertHasNoErrors();
    $order->refresh();
    expect($order->dispute_outcome)->toBe('part-refund')->and($order->dispute_refund_minor)->toBe(40000)->and($order->disputeOpen())->toBeFalse();
    Notification::assertSentTo($order->client, ServiceOrderUpdated::class, fn ($n) => $n->event === 'settled');
    expect(AuditLog::where('action', 'service_order.dispute_settled')->exists())->toBeTrue();
});

test('an active project-management order has a workspace the team writes and the client reads (FR-91)', function () {
    $client = userWithRole(Role::Client);
    $staff = userWithRole(Role::Staff);
    $order = work()->orderCustom($client, 'Run our licence application', 'Manage the exploration licence application end to end, weekly updates please.');
    $order->update(['type' => 'pm']);
    work()->assign($staff, $order->fresh(), $staff);
    work()->accept($staff, $order->fresh(), 500000, 'USD', null);

    Livewire::actingAs($staff)->test(PmWorkspace::class, ['orderId' => $order->id])
        ->set('milestone', 'File the application at DGSM')->set('dueOn', now()->addWeek()->toDateString())->call('addMilestone')->assertHasNoErrors()
        ->set('note', 'Collected the survey coordinates and the company documents.')->call('saveNote')->assertHasNoErrors();
    $m = ServiceOrderMilestone::sole();

    Livewire::actingAs($client)->test(PmWorkspace::class, ['orderId' => $order->id])
        ->assertSee('File the application at DGSM')->assertSee('Collected the survey coordinates')->assertDontSee('Save the note')
        ->call('toggle', $m->id)->assertForbidden();
    expect($m->fresh()->done_at)->toBeNull();

    Livewire::actingAs(userWithRole(Role::Client))->test(PmWorkspace::class, ['orderId' => $order->id])->assertForbidden();
    $this->actingAs($client)->get(route('dashboard.service-orders.show', $order))->assertSee('Project workspace');
});
