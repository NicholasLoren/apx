<?php

use App\Enums\Role;
use App\Livewire\Consultations\RequestForm;
use App\Livewire\Dashboard\ListEditor;
use App\Livewire\Dashboard\ListingForm;
use App\Livewire\Dashboard\Prices;
use App\Models\AuditLog;
use App\Models\ListingType;
use App\Models\ListOption;
use App\Models\Mineral;
use App\Models\Price;
use App\Support\HomeContent;
use App\Support\Lists\Lists;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

it('serves prices from the database, with the 30-day change and trend from the history', function () {
    $copper = HomeContent::mineral('copper');

    expect($copper['price'])->toBe(9813.0)
        ->and($copper['unit'])->toBe('/t')
        ->and($copper['change'])->toEqualWithDelta(0.6, 0.01)
        ->and($copper['priceSample'])->toBeTrue()
        ->and($copper['history'])->toHaveCount(31)
        ->and(HomeContent::trend($copper['history']))->toStartWith('M0.0 ')
        ->and(HomeContent::mineral('marble')['price'])->toBeNull();

    $this->get('/prices')->assertOk()->assertSee('$9,813 /t')->assertSee('Some prices are samples');
    $this->get('/')->assertOk()->assertSee('Sample prices, not live');
});

it('lets analysts record, correct and remove prices, and keeps others out', function () {
    $analyst = userWithRole(Role::Analyst);
    $today = today()->toDateString();

    // A real price for today replaces the sample for today, and the site shows it.
    $page = Livewire::actingAs($analyst)->withQueryParams(['mineral' => 'copper'])->test(Prices::class)
        ->assertSee('Record a price')->assertSee('31 entries are sample prices')
        ->set('form.amount', '9950.5')->set('form.unit', 't')->set('form.source', 'LME cash')->call('save')
        ->assertHasNoErrors();
    $copper = Mineral::where('slug', 'copper')->first();
    $latest = $copper->prices()->reorder()->latest('recorded_on')->first();
    expect($latest->amount)->toBe(9950.5)->and($latest->sample)->toBeFalse()->and($latest->recorded_on->toDateString())->toBe($today)
        ->and($copper->prices()->count())->toBe(31)
        ->and(HomeContent::mineral('copper'))->price->toBe(9950.5)->priceSource->toBe('LME cash')->priceSample->toBeFalse()
        ->and(AuditLog::where('action', 'price.recorded')->count())->toBe(1);

    // One real price per day; no future dates; units come from the list.
    $page->set('form.amount', '9000')->set('form.recorded_on', $today)->call('save')->assertHasErrors(['form.recorded_on' => 'unique']);
    $page->set('form.recorded_on', today()->addDay()->toDateString())->call('save')->assertHasErrors(['form.recorded_on']);
    $page->set('form.recorded_on', $today)->set('form.unit', 'bushel')->call('save')->assertHasErrors(['form.unit']);

    // Correct an entry, then remove it.
    $page->call('edit', $latest->id)->assertSet('form.amount', '9950.5')->set('form.amount', '9960')->call('save')->assertHasNoErrors();
    expect($latest->fresh()->amount)->toBe(9960.0)->and(AuditLog::where('action', 'price.corrected')->count())->toBe(1);
    $page->call('delete', $latest->id);
    expect(Price::find($latest->id))->toBeNull();

    // An entry of another mineral cannot be reached from this one.
    $tin = Mineral::where('slug', 'tin')->first()->prices()->first();
    Livewire::actingAs($analyst)->withQueryParams(['mineral' => 'copper'])->test(Prices::class)->call('edit', $tin->id)->assertNotFound();

    // Samples go in one go.
    $page->call('removeSamples');
    expect($copper->prices()->count())->toBe(0)->and(HomeContent::mineral('copper')['price'])->toBeNull();

    Livewire::actingAs(userWithRole(Role::Staff))->test(Prices::class)->assertForbidden();
    $this->actingAs(userWithRole(Role::Client))->get('/dashboard/prices')->assertForbidden();
    $this->actingAs($analyst)->get('/dashboard/prices')->assertOk()->assertSee('Prices');
});

it('lets admins rename, add, hide, reorder and remove dropdown values', function () {
    $admin = userWithRole(Role::Admin);
    $ore = ListingType::where('slug', 'ore')->first();

    $page = Livewire::actingAs($admin)->test(ListEditor::class, ['list' => 'listing-types'])
        ->assertSee('Listing types')
        ->set("names.{$ore->id}", 'Ore and concentrate')->assertHasNoErrors();
    expect($ore->fresh()->name)->toBe('Ore and concentrate')
        ->and(Lists::options('listing-types')['ore'])->toBe('Ore and concentrate');

    // Names are unique within a list.
    $page->set("names.{$ore->id}", 'Tailings')->assertHasErrors(["names.{$ore->id}" => 'unique']);

    // Units: the short form is typed; hidden units leave the listing form but old listings keep theirs.
    $page = Livewire::actingAs($admin)->test(ListEditor::class, ['list' => 'units'])->set('newSlug', 'lb')->set('newName', 'per pound')->call('add')->assertHasNoErrors();
    expect(Lists::options('units'))->toHaveKey('lb');
    $page->set('newSlug', 'lb')->set('newName', 'per lb')->call('add')->assertHasErrors(['newSlug' => 'unique']);

    $lb = ListOption::where(['list' => 'units', 'slug' => 'lb'])->first();
    $page->call('toggleHidden', $lb->id);
    expect(Lists::options('units'))->not->toHaveKey('lb')
        ->and(Lists::options('units', 'lb'))->toHaveKey('lb');

    // Reorder: the new unit moves up one.
    $before = array_keys(Lists::names('units'));
    $page->call('move', $lb->id, -1);
    $after = array_keys(Lists::names('units'));
    expect(array_search('lb', $after))->toBe(array_search('lb', $before) - 1);

    // A unit records use cannot be removed; an unused one can.
    $tonne = ListOption::where(['list' => 'units', 'slug' => 't'])->first();
    $page->call('remove', $tonne->id);
    expect(ListOption::find($tonne->id))->not->toBeNull();
    $page->call('remove', $lb->id);
    expect(ListOption::find($lb->id))->toBeNull()
        ->and(AuditLog::where('action', 'like', 'list.%')->pluck('action')->unique()->sort()->values()->all())
        ->toBe(['list.added', 'list.hidden', 'list.removed', 'list.renamed', 'list.reordered']);

    // Services feed the consultation form; a hidden service is refused there.
    $geology = ListOption::where(['list' => 'services', 'slug' => 'geology'])->first();
    Livewire::actingAs($admin)->test(ListEditor::class, ['list' => 'services'])->call('toggleHidden', $geology->id);
    Livewire::test(RequestForm::class)->set('name', 'Ann Visitor')->set('email', 'ann@example.com')
        ->set('service', 'geology')->set('details', str_repeat('Need help with a survey. ', 2))->call('submit')->assertHasErrors(['service']);

    // Reasons feed the moderation chips.
    Livewire::actingAs($admin)->test(ListEditor::class, ['list' => 'reasons'])->set('newName', 'The district is wrong.')->call('add')->assertHasNoErrors();
    expect(Lists::options('reasons'))->toContain('The district is wrong.');
});

it('keeps dropdown lists to people with the settings permissions', function () {
    Livewire::actingAs(userWithRole(Role::Analyst))->test(ListEditor::class)->assertForbidden();
    $this->actingAs($client = userWithRole(Role::Client))->get('/dashboard/settings/lists')->assertForbidden();
    $this->actingAs($client)->get('/dashboard/settings/lists/units')->assertForbidden();
    $admin = userWithRole(Role::Admin);
    $this->actingAs($admin)->get('/dashboard/settings/lists/units')->assertOk()
        ->assertSee('Price units')->assertSee('per tonne')->assertSee('Dropdown lists');
    $this->actingAs($admin)->get('/dashboard/settings/general')->assertOk()->assertSee('Mineral groups');

    // Every list and section has its own address; the old query-string links still land.
    $this->actingAs($admin)->get('/dashboard/settings/lists?list=reasons')->assertRedirect('/dashboard/settings/lists/reasons');
    $this->actingAs($admin)->get('/dashboard/settings/lists')->assertRedirect('/dashboard/settings/lists/mineral-groups');
    $this->actingAs($admin)->get('/dashboard/settings?tab=branding')->assertRedirect('/dashboard/settings/branding');
    $this->actingAs($admin)->get('/dashboard/settings')->assertRedirect('/dashboard/settings/general');
    $this->actingAs($admin)->get('/dashboard/settings/lists/nonsense')->assertNotFound();
    expect(fn () => Livewire::actingAs($admin)->test(ListEditor::class, ['list' => 'units'])->set('list', 'services'))
        ->toThrow(CannotUpdateLockedPropertyException::class);
});

it('offers the listing form the visible types and units only', function () {
    ListingType::where('slug', 'equipment')->update(['hidden' => true]);
    Lists::forget('listing-types');

    Livewire::actingAs(userWithRole(Role::Lister))->test(ListingForm::class)
        ->assertDontSee('Equipment')->assertSee('per troy ounce')
        ->set('type', 'equipment')->call('submit')->assertHasErrors(['type']);
});
