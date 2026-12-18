<?php

use App\Enums\Role;
use App\Livewire\Dashboard\ListingForm;
use App\Models\AuditLog;
use App\Models\District;
use App\Models\Listing;
use Database\Seeders\MineralsSeeder;
use Database\Seeders\TaxonomySeeder;
use Livewire\Livewire;

/** FR-48 offer terms and FR-49 specification sheets (docs/09-p2p-exchange.md, step A). */
beforeEach(function () {
    seedRoles();
    app(TaxonomySeeder::class)->run();
    app(MineralsSeeder::class)->run();
    District::forceCreate(['name' => 'Kasese', 'slug' => 'kasese']);
});

function orePilot()
{
    return Livewire::actingAs(userWithRole(Role::Lister))->test(ListingForm::class)
        ->set('type', 'ore')->set('title', 'Gold doré bars from Mubende, 2 kg')
        ->set('body', str_repeat('Doré from a licensed small-scale plant, assayed in Kampala. ', 2))
        ->set('intents', ['sale'])->set('district', 'kasese');
}

it('saves trading terms and keeps orders within the quantity available', function () {
    $form = orePilot()->set('minerals', ['copper'])
        ->set('priceMode', 'fixed')->set('amount', '2900')->set('currency', 'USD')->set('unit', 't')->set('negotiable', true)
        ->set('quantity', '100')->set('minOrder', '50')->set('maxOrder', '40')
        ->set('paymentMethods', ['bank-transfer'])->set('fulfilment', ['collection', 'inspection'])
        ->call('save')->assertHasErrors(['minOrder']);

    $form->set('minOrder', '5')->set('maxOrder', '150')->call('save')->assertHasErrors(['maxOrder']);
    $form->set('maxOrder', '40')->set('paymentMethods', ['cash'])->call('save')->assertHasErrors(['paymentMethods.0']);

    $form->set('paymentMethods', ['bank-transfer', 'mtn-momo'])->set('fulfilmentNote', 'Collect at Kilembe portal, weekdays.')
        ->call('save')->assertHasNoErrors();

    $listing = Listing::sole();
    expect($listing->quantity)->toBe(100.0)->and($listing->orderLimits())->toBe([5.0, 40.0])
        ->and($listing->negotiable)->toBeTrue()
        ->and($listing->paymentMethodNames())->toBe(['MTN Mobile Money', 'Bank transfer'])
        ->and($listing->fulfilment)->toBe(['collection', 'inspection']);
});

it('asks for gold details only when gold is tagged, and checks each field by its type', function () {
    $form = orePilot()->set('minerals', ['copper']);
    expect(array_keys($form->viewData('fields')))->not->toContain('purity');

    $form->set('minerals', ['gold'])
        ->set('specs', ['gold_form' => 'nuggets', 'purity' => '120', 'assay_date' => now()->addDay()->toDateString()])
        ->call('save')->assertHasErrors(['specs.gold_form', 'specs.purity', 'specs.assay_date']);

    $form->set('specs', ['gold_form' => 'dore', 'purity' => '92.5', 'gold_content' => '1850', 'lab' => 'DGSM laboratory', 'assay_date' => '2026-11-02'])
        ->set('priceMode', 'offers')->set('unit', 'kg')
        ->set('paymentMethods', ['bank-transfer'])->set('fulfilment', ['inspection'])
        ->call('save')->assertHasNoErrors();

    $details = collect(Listing::sole()->details())->pluck('value', 'label');
    expect($details['Gold form'])->toBe('Doré')->and($details['Declared purity (%)'])->toBe('92.5')
        ->and($details['Assay laboratory'])->toBe('DGSM laboratory');
});

it('keeps mines and claims off the exchange', function () {
    Livewire::actingAs(userWithRole(Role::Lister))->test(ListingForm::class)
        ->set('type', 'mine')->set('title', 'Small gold mine near Mubende, 12 ha')
        ->set('quantity', '5')->set('paymentMethods', ['card'])->set('priceMode', 'offers')
        ->call('save')->assertHasNoErrors();

    $mine = Listing::sole();
    expect($mine->quantity)->toBeNull()->and($mine->payment_methods)->toBeNull()->and($mine->price_unit)->toBeNull()
        ->and($mine->isOrderableType())->toBeFalse();
});

it('lets the owner pause and resume a live offer, which stays public', function () {
    $listing = exchangeOffer();
    expect($listing->takesOrders())->toBeTrue();

    $form = Livewire::actingAs($listing->owner)->test(ListingForm::class, ['listing' => $listing])
        ->call('pause')->assertSee('Paused');
    expect($listing->fresh()->takesOrders())->toBeFalse()->and($listing->fresh()->isPublic())->toBeTrue()
        ->and(AuditLog::where('action', 'listing.paused')->exists())->toBeTrue();

    $this->get('/marketplace/'.$listing->slug)->assertOk()->assertSee('The seller has paused new orders')
        ->assertSee('Bank transfer')->assertSee('5 t to 40 t');

    $form->call('resume');
    expect($listing->fresh()->takesOrders())->toBeTrue();

    // Nobody else can.
    Livewire::actingAs(userWithRole(Role::Lister))->test(ListingForm::class, ['listing' => $listing])->assertForbidden();
});
