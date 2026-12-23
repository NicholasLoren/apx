<?php

use App\Enums\Role;
use App\Livewire\Dashboard\Prices;
use App\Models\AuditLog;
use App\Models\Mineral;
use App\Models\Price;
use App\Models\PriceFeed;
use App\Support\HomeContent;
use App\Support\Prices\PriceFeeds;
use App\Support\Settings\Settings;
use App\Support\Xlsx;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/** A small workbook laid out like the World Bank's: three title lines, names, then one row per month. */
function worldBankWorkbook(array $months): string
{
    $path = Xlsx::write(['', 'Copper', 'Tin', 'Gold'], array_map(fn ($month, $values) => [$month, ...$values], array_keys($months), $months),
        'Monthly Prices', [['World Bank Commodity Price Data (The Pink Sheet)', 'title'], ['monthly prices in nominal US dollars', 'plain'], ['Updated on December 02, 2026', 'plain']]);
    $body = file_get_contents($path);
    unlink($path);

    return $body;
}

it('installs the free World Bank feed for the minerals it covers', function () {
    expect(PriceFeed::with('mineral')->get()->mapWithKeys(fn ($f) => [$f->mineral->slug => [$f->source, $f->symbol, $f->unit]])->all())
        ->toMatchArray([
            'copper' => ['worldbank', 'Copper', 't'],
            'tin' => ['worldbank', 'Tin', 't'],
            'gold' => ['worldbank', 'Gold', 'oz'],
            'iron-ore' => ['worldbank', 'Iron ore, cfr spot', 't'],
        ]);
});

it('fetches World Bank monthly prices, replaces sample prices and keeps prices staff typed in', function () {
    Http::fake(['thedocs.worldbank.org/*' => Http::response(worldBankWorkbook([
        '2026M09' => ['12950', '43000', '3700'],
        '2026M10' => ['13020.5', '43800', '3790'],
        '2026M11' => ['13109', '44151', '3821'],
    ]))]);
    $copper = Mineral::where('slug', 'copper')->first();
    $gold = Mineral::where('slug', 'gold')->first();
    // A price the team typed in for the last day of October stays.
    $gold->prices()->create(['amount' => 3800, 'unit' => 'oz', 'recorded_on' => '2026-10-31', 'source' => 'LBMA', 'created_by' => userWithRole(Role::Analyst)->id]);

    $this->artisan('apx:prices:fetch')->assertSuccessful();

    expect($copper->prices()->where('sample', true)->count())->toBe(0)
        ->and($copper->prices()->pluck('amount', 'recorded_on')->mapWithKeys(fn ($a, $d) => [substr($d, 0, 10) => $a])->all())
        ->toBe(['2026-09-30' => 12950.0, '2026-10-31' => 13020.5, '2026-11-30' => 13109.0])
        ->and($gold->prices()->whereDate('recorded_on', '2026-10-31')->value('amount'))->toBe(3800.0)
        ->and($gold->prices()->whereDate('recorded_on', '2026-11-30')->value('source'))->toBe('World Bank Pink Sheet');

    $feed = $copper->priceFeed()->first();
    expect($feed->last_amount)->toBe(13109.0)->and($feed->last_recorded_on->toDateString())->toBe('2026-11-30')->and($feed->last_error)->toBeNull();

    // A monthly average is not "out of date" the day after its month: the World Bank feed allows 50 days.
    $this->travelTo('2026-12-23');
    expect(HomeContent::mineral('copper'))->price->toBe(13109.0)->priceStale->toBeFalse()->priceSource->toBe('World Bank Pink Sheet');
    $this->get('/prices')->assertSee('World Bank Pink Sheet (LME grade A, monthly average)');
    $this->travelTo('2027-01-20');
    expect(HomeContent::mineral('copper')['priceStale'])->toBeTrue();

    // Not due again for 24 hours (Settings → Prices).
    Http::fake(fn () => throw new RuntimeException('should not be asked'));
    $this->travelTo('2026-12-23 01:00');
    $this->artisan('apx:prices:fetch')->assertSuccessful();
});

it('records the error on each feed when a source fails, and keeps the last price', function () {
    Http::fake(['*' => Http::response('Not here', 404)]);
    $this->artisan('apx:prices:fetch')->assertSuccessful();

    $feed = Mineral::where('slug', 'copper')->first()->priceFeed;
    expect($feed->last_error)->toContain('could not be downloaded')->and($feed->last_success_at)->toBeNull()
        ->and(HomeContent::mineral('copper')['price'])->toBe(9813.0);
});

it('turns Metals-API and MetalpriceAPI rates into US dollars per unit, and reads Metals.dev', function () {
    app(Settings::class)->save(['prices.metals_api_key' => 'ma-key', 'prices.metalpriceapi_key' => 'mp-key', 'prices.metals_dev_key' => 'md-key']);
    Http::fake([
        'metals-api.com/*' => Http::response(['success' => true, 'timestamp' => 1766448000, 'base' => 'USD', 'rates' => ['XCU' => 0.0026968, 'TIN' => 0.0007]]),
        'api.metalpriceapi.com/*' => Http::response(['success' => true, 'timestamp' => 1766448000, 'base' => 'USD', 'rates' => ['XSN' => 0.000714, 'USDXSN' => 1400.5]]),
        'api.metals.dev/*' => Http::response(['status' => 'success', 'currency' => 'USD', 'unit' => 'toz', 'metals' => ['gold' => 4100.25],
            'timestamps' => ['metal' => '2026-12-23T06:16:02.829Z']]),
    ]);
    $set = fn ($slug, $source, $symbol, $factor, $unit) => Mineral::where('slug', $slug)->first()->priceFeed()
        ->updateOrCreate([], ['source' => $source, 'symbol' => $symbol, 'factor' => $factor, 'unit' => $unit]);
    $set('copper', 'metals_api', 'XCU', 35273.9619, 't');
    $set('tin', 'metalpriceapi', 'XSN', 35273.9619, 't');
    $set('gold', 'metals_dev', 'gold', 1, 'oz');

    $this->artisan('apx:prices:fetch')->assertSuccessful();

    $latest = fn ($slug) => Mineral::where('slug', $slug)->first()->prices()->reorder()->latest('recorded_on')->first();
    expect(round($latest('copper')->amount))->toBe(round(35273.9619 / 0.0026968))
        ->and($latest('copper')->recorded_on->toDateString())->toBe(date('Y-m-d', 1766448000))
        ->and($latest('tin')->amount)->toBe(round(1400.5 * 35273.9619, 4)) // the USDXSN figure, not 1 / rate
        ->and($latest('gold')->amount)->toBe(4100.25)
        ->and($latest('gold')->recorded_on->toDateString())->toBe('2026-12-23')
        ->and($latest('gold')->source)->toBe('Metals.dev');
    Http::assertSent(fn ($r) => str_contains($r->url(), 'metals-api.com/api/latest') && $r['access_key'] === 'ma-key' && $r['symbols'] === 'XCU');
    Http::assertSent(fn ($r) => str_contains($r->url(), 'metalpriceapi.com') && $r->hasHeader('X-API-KEY', 'mp-key') && $r['currencies'] === 'XSN');
});

it('shows the provider\'s error message, including Metals-API errors inside "data"', function () {
    app(Settings::class)->save(['prices.metals_api_key' => 'ma-key']);
    Http::fake(['metals-api.com/*' => Http::response(['data' => ['success' => false, 'error' => ['code' => 400, 'type' => 'invalid_symbol', 'info' => 'The symbol COPPERX is invalid.']]])]);
    $feed = Mineral::where('slug', 'copper')->first()->priceFeed;
    $feed->update(['source' => 'metals_api', 'symbol' => 'COPPERX']);

    $this->artisan('apx:prices:fetch')->assertSuccessful();

    expect($feed->fresh()->last_error)->toBe('The symbol COPPERX is invalid.');
});

it('does not ask a paid source without its key', function () {
    Http::fake();
    Mineral::where('slug', 'copper')->first()->priceFeed->update(['source' => 'metalpriceapi', 'symbol' => 'XCU']);
    PriceFeed::where('source', 'worldbank')->update(['active' => false]);

    $this->artisan('apx:prices:fetch')->assertSuccessful();

    Http::assertNothingSent();
    expect(Mineral::where('slug', 'copper')->first()->priceFeed->last_error)->toContain('API key');
});

it('lets people who can change price settings set up, fetch and remove a feed in Dashboard → Prices', function () {
    Http::fake(['thedocs.worldbank.org/*' => Http::response(worldBankWorkbook(['2026M11' => ['13109', '44151', '3821']]))]);
    $admin = userWithRole(Role::Admin);

    Livewire::actingAs(userWithRole(Role::Analyst))->withQueryParams(['mineral' => 'cobalt'])->test(Prices::class)
        ->assertDontSee('Add feed')->call('saveFeed')->assertForbidden();

    Livewire::actingAs($admin)->withQueryParams(['mineral' => 'cobalt'])->test(Prices::class)
        ->assertSee('Automatic price')
        ->set('feed.source', 'metals_api')->set('feed.symbol', '')->call('saveFeed')->assertHasErrors(['feed.symbol'])
        ->set('feed.symbol', 'LCO')->set('feed.factor', '35273.9619')->set('feed.unit', 'kg')->set('feed.basis', 'Cobalt metal')->call('saveFeed')
        ->assertHasNoErrors()->assertSee('This source needs its API key');

    $feed = Mineral::where('slug', 'cobalt')->first()->priceFeed;
    expect($feed)->source->toBe('metals_api')->symbol->toBe('LCO')->unit->toBe('kg')
        ->and(AuditLog::where('action', 'price.feed_added')->exists())->toBeTrue();

    Livewire::actingAs($admin)->withQueryParams(['mineral' => 'tin'])->test(Prices::class)
        ->call('fetchFeed')->assertSee('Last fetched')->assertSee('$44,151');
    expect(Price::whereHas('mineral', fn ($q) => $q->where('slug', 'tin'))->whereDate('recorded_on', '2026-11-30')->value('amount'))->toBe(44151.0);

    Livewire::actingAs($admin)->withQueryParams(['mineral' => 'cobalt'])->test(Prices::class)->call('removeFeed');
    expect(Mineral::where('slug', 'cobalt')->first()->priceFeed)->toBeNull()
        ->and(AuditLog::where('action', 'price.feed_removed')->exists())->toBeTrue();
});

it('keeps feeds off when Settings → Prices turns them off', function () {
    app(Settings::class)->save(['prices.feeds_enabled' => false]);
    expect(collect(app(Schedule::class)->events())
        ->first(fn ($e) => str_contains($e->command, 'apx:prices:fetch'))->filtersPass(app()))->toBeFalse();
});

it('keeps the default feeds the migration installs in step with the seeder', function () {
    expect(PriceFeeds::installDefaults(Mineral::pluck('id', 'slug')->all()))->toBe(0);
});
