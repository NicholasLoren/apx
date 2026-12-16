<?php

use App\Enums\Role;
use App\Livewire\Dashboard\Prices;
use App\Models\AuditLog;
use App\Models\Mineral;
use App\Models\PriceQuote;
use App\Support\HomeContent;
use App\Support\Settings\Settings;
use Livewire\Livewire;

it('flags a price as out of date once it is older than Settings → Prices allows', function () {
    expect(HomeContent::mineral('copper'))->priceStale->toBeFalse()->priceQuote->toBeFalse();
    $this->get('/prices')->assertOk()->assertDontSee('>Out of date<', false);

    // Today's price stays current until 24 hours after the day ends.
    $this->travel(1)->days();
    expect(HomeContent::mineral('copper')['priceStale'])->toBeFalse();
    $this->travel(1)->days();
    expect(HomeContent::mineral('copper')['priceStale'])->toBeTrue()
        ->and(HomeContent::priceStatus()['stale'])->toBeTrue();
    $this->get('/prices')->assertOk()->assertSee('Out of date')->assertSee('$9,813 /t');
    $this->get('/atlas/copper')->assertOk()->assertSee('Out of date')->assertSee('Last known price.');

    // A longer threshold makes it current again.
    app(Settings::class)->save(['prices.stale_hours' => 72]);
    expect(HomeContent::mineral('copper')['priceStale'])->toBeFalse();
});

it('shows the basis of a price next to its source', function () {
    Livewire::actingAs(userWithRole(Role::Analyst))->withQueryParams(['mineral' => 'copper'])->test(Prices::class)
        ->set('form.amount', '9950')->set('form.source', 'LME')->set('form.basis', '99.99% Cu, cash settlement')->call('save')
        ->assertHasNoErrors();

    expect(HomeContent::mineral('copper')['priceBasis'])->toBe('99.99% Cu, cash settlement');
    $this->get('/prices')->assertSee('LME (99.99% Cu, cash settlement)');
});

it('lets people with prices.override set and end a manual quote, with a reason and an end date', function () {
    $analyst = userWithRole(Role::Analyst);
    $page = Livewire::actingAs($analyst)->withQueryParams(['mineral' => 'copper'])->test(Prices::class)->assertSee('Manual quote');

    // Reason and an end date within the limit are required.
    $page->set('quote.amount', '9500')->set('quote.reason', '')->call('setQuote')->assertHasErrors(['quote.reason' => 'required']);
    $page->set('quote.reason', 'LME feed shows a stale close')->set('quote.expires_on', now()->addDays(30)->toDateString())
        ->call('setQuote')->assertHasErrors(['quote.expires_on']);
    $page->set('quote.expires_on', now()->subDay()->toDateString())->call('setQuote')->assertHasErrors(['quote.expires_on']);

    $page->set('quote.expires_on', now()->addDays(3)->toDateString())->set('quote.basis', 'Cathode, ex-works')->call('setQuote')->assertHasNoErrors();
    $quote = PriceQuote::sole();
    expect($quote->isActive())->toBeTrue()->and($quote->reason)->toBe('LME feed shows a stale close')
        ->and(AuditLog::where('action', 'price.quoted')->sole()->meta)->reason->toBe('LME feed shows a stale close');

    // The site shows the quote instead of the latest entry, with no 30-day change; the reason stays internal.
    expect(HomeContent::mineral('copper'))->price->toBe(9500.0)->priceQuote->toBeTrue()->change->toBeNull()->priceBasis->toBe('Cathode, ex-works');
    $this->get('/atlas/copper')->assertSee('$9,500 /t')->assertSee('Manual quote')->assertDontSee('stale close');

    // A new quote replaces the one in force.
    $page->set('quote.amount', '9600')->set('quote.reason', 'Corrected quote from the desk')->call('setQuote')->assertHasNoErrors();
    expect(PriceQuote::active()->count())->toBe(1)->and(HomeContent::mineral('copper')['price'])->toBe(9600.0);

    // Ending it brings the latest entry back.
    $page->call('endQuote', PriceQuote::active()->sole()->id);
    expect(PriceQuote::active()->count())->toBe(0)->and(HomeContent::mineral('copper'))->price->toBe(9813.0)->priceQuote->toBeFalse()
        ->and(AuditLog::where('action', 'price.quote_ended')->count())->toBe(1);
});

it('lets a quote expire on its own without clearing the cache', function () {
    $copper = Mineral::where('slug', 'copper')->first();
    $copper->quotes()->create(['amount' => 9000, 'unit' => 't', 'reason' => 'Short test quote', 'expires_at' => now()->addHour()]);

    expect(HomeContent::mineral('copper')['price'])->toBe(9000.0);
    $this->travel(2)->hours();
    expect(HomeContent::mineral('copper'))->price->toBe(9813.0)->priceQuote->toBeFalse();
});

it('keeps manual quotes to people with prices.override, and quotes to the open mineral', function () {
    $tin = Mineral::where('slug', 'tin')->first();
    $quote = $tin->quotes()->create(['amount' => 30000, 'unit' => 't', 'reason' => 'Tin desk quote', 'expires_at' => now()->addDay()]);

    // Staff can't open prices at all; an analyst on copper can't end tin's quote.
    Livewire::actingAs(userWithRole(Role::Staff))->test(Prices::class)->assertForbidden();
    Livewire::actingAs(userWithRole(Role::Analyst))->withQueryParams(['mineral' => 'copper'])->test(Prices::class)
        ->call('endQuote', $quote->id)->assertNotFound();
    expect($quote->fresh()->isActive())->toBeTrue();

    // Without prices.override the quote form is hidden and the action refused.
    $analyst = userWithRole(Role::Analyst);
    $analyst->revokePermissionTo('prices.override');
    foreach ($analyst->roles as $role) {
        $role->revokePermissionTo('prices.override');
    }
    app()['cache']->forget('spatie.permission.cache');
    Livewire::actingAs($analyst->fresh())->withQueryParams(['mineral' => 'tin'])->test(Prices::class)
        ->assertDontSee('Set quote')->assertSee('Manual quotes need the permission')
        ->set('quote.amount', '1')->set('quote.reason', 'Should not work')->call('setQuote')->assertForbidden();
});

it('keeps reported global demand with its year and source, apart from the price', function () {
    $page = Livewire::actingAs(userWithRole(Role::Analyst))->withQueryParams(['mineral' => 'cobalt'])->test(Prices::class);

    $page->set('demand.value', '222')->set('demand.unit', 'kt')->call('saveDemand')->assertHasErrors(['demand.year', 'demand.source']);
    $page->set('demand.year', (string) (now()->year + 1))->set('demand.source', 'USGS')->call('saveDemand')->assertHasErrors(['demand.year']);
    $page->set('demand.value', '222.5')->set('demand.year', '2024')->set('demand.source', 'USGS Mineral Commodity Summaries 2025')->call('saveDemand')->assertHasNoErrors();

    expect(HomeContent::mineral('cobalt')['demand'])->toBe(['value' => 222.5, 'unit' => 'kt', 'year' => 2024, 'source' => 'USGS Mineral Commodity Summaries 2025'])
        ->and(AuditLog::where('action', 'mineral.demand_updated')->count())->toBe(1);
    $this->get('/atlas/cobalt')->assertSee('Reported global demand')->assertSee('222.5 kt')->assertSee('In 2024, as reported by USGS Mineral Commodity Summaries 2025. Not a live figure.');

    $page->call('clearDemand');
    expect(HomeContent::mineral('cobalt')['demand'])->toBeNull();
    $this->get('/atlas/cobalt')->assertDontSee('Reported global demand');

    // Demand needs minerals.update.
    Livewire::actingAs(userWithRole(Role::Staff))->test(Prices::class)->assertForbidden();
});

it('adds a Prices settings group for admins', function () {
    $admin = userWithRole(Role::Admin);
    $this->actingAs($admin)->get('/dashboard/settings/prices')->assertOk()->assertSee('Flag a price as out of date')->assertSee('Longest a manual quote can last');
    $this->actingAs(userWithRole(Role::Analyst))->get('/dashboard/settings/prices')->assertForbidden();
});
