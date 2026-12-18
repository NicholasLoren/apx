<?php

use App\Enums\Role;
use App\Livewire\Dashboard\LocalPrices;
use App\Livewire\Dashboard\Prices;
use App\Models\AuditLog;
use App\Models\District;
use App\Models\LocalPrice;
use App\Models\Mineral;
use App\Support\HomeContent;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

beforeEach(function () {
    $this->mubende = District::firstOrCreate(['slug' => 'mubende'], ['name' => 'Mubende']);
    $this->gold = Mineral::where('slug', 'gold')->firstOrFail();
});

it('lets analysts record, correct and remove local buying prices (FR-35)', function () {
    $analyst = userWithRole(Role::Analyst);
    $benchmark = HomeContent::mineral('gold')['price'];

    Livewire::actingAs($analyst)->withQueryParams(['mineral' => 'gold'])->test(Prices::class)
        ->assertSeeLivewire(LocalPrices::class);

    $page = Livewire::actingAs($analyst)->test(LocalPrices::class, ['mineralId' => $this->gold->id])
        ->call('save')->assertHasErrors(['form.amount' => 'required', 'form.district' => 'required', 'form.source' => 'required'])
        ->set('form.amount', '210000')->set('form.currency', 'UGX')->set('form.unit', 'oz')
        ->set('form.district', 'mubende')->set('form.place', 'Kitumbi')->set('form.source', 'Phone survey of buyers')
        ->set('form.recorded_on', now()->addDays(2)->toDateString())->call('save')->assertHasErrors(['form.recorded_on'])
        ->set('form.recorded_on', today()->toDateString())->call('save')->assertHasNoErrors()
        ->assertSet('form.district', 'mubende')->assertSet('form.source', 'Phone survey of buyers'); // ready for the next entry

    $entry = LocalPrice::sole();
    expect($entry)->price_minor->toBe(210000)->currency->toBe('UGX')->created_by->toBe($analyst->id)
        ->and($entry->shown())->toBe('UGX 210,000 /oz')
        ->and($entry->location())->toBe('Kitumbi, Mubende')
        ->and(HomeContent::mineral('gold')['price'])->toBe($benchmark) // the benchmark is untouched
        ->and(AuditLog::where('action', 'local_price.recorded')->first()->meta['price'])->toBe('UGX 210,000 /oz');

    $page->call('edit', $entry->id)->set('form.amount', '205000')->call('save')->assertHasNoErrors();
    expect($entry->fresh()->price_minor)->toBe(205000)
        ->and(AuditLog::where('action', 'local_price.corrected')->first()->meta['changes']['price'])->toBe(['from' => 'UGX 210,000 /oz', 'to' => 'UGX 205,000 /oz']);

    $page->call('delete', $entry->id);
    expect(LocalPrice::count())->toBe(0)->and(AuditLog::where('action', 'local_price.removed')->count())->toBe(1);
});

it('keeps people without price permissions out, and the mineral fixed', function () {
    Livewire::actingAs(userWithRole(Role::Staff))->test(LocalPrices::class, ['mineralId' => $this->gold->id])->assertForbidden();

    $entry = LocalPrice::create(['mineral_id' => $this->gold->id, 'price_minor' => 1000, 'currency' => 'USD', 'unit' => 'oz',
        'district_id' => $this->mubende->id, 'recorded_on' => today(), 'source' => 'Survey']);
    $copper = Mineral::where('slug', 'copper')->value('id');
    $page = Livewire::actingAs(userWithRole(Role::Analyst))->test(LocalPrices::class, ['mineralId' => $copper]);
    $page->call('delete', $entry->id)->assertNotFound();
    expect(LocalPrice::count())->toBe(1);
    expect(fn () => Livewire::actingAs(userWithRole(Role::Analyst))->test(LocalPrices::class, ['mineralId' => $copper])->set('mineralId', $this->gold->id))
        ->toThrow(CannotUpdateLockedPropertyException::class);
});

it('shows the latest local price per place on the atlas page, apart from the global price', function () {
    $kasese = District::firstOrCreate(['slug' => 'kasese'], ['name' => 'Kasese']);
    $add = fn ($minor, $district, $place, $daysAgo) => LocalPrice::create(['mineral_id' => $this->gold->id, 'price_minor' => $minor, 'currency' => 'UGX', 'unit' => 'oz',
        'district_id' => $district->id, 'place' => $place, 'recorded_on' => today()->subDays($daysAgo), 'source' => 'Buyer survey']);
    $add(200000, $this->mubende, 'Kitumbi', 10);
    $add(215000, $this->mubende, 'Kitumbi', 2); // newer, same place: replaces the one above
    $add(190000, $kasese, null, 5);
    $add(150000, $kasese, 'Old market', 400); // older than a year

    $this->get('/atlas/gold')->assertOk()
        ->assertSeeInOrder(['Global price', 'Local buying prices', 'UGX 215,000 /oz', 'Local buying price, Kitumbi, Mubende', 'UGX 190,000 /oz', 'Local buying price, Kasese'])
        ->assertDontSee('UGX 200,000')->assertDontSee('Old market');
    $this->get('/atlas/copper')->assertOk()->assertDontSee('Local buying prices');
});
