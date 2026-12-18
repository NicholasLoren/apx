<?php

use App\Enums\Role;
use App\Livewire\Dashboard\Mines;
use App\Livewire\Mines\Browse;
use App\Models\AuditLog;
use App\Models\District;
use App\Models\Mine;
use App\Models\Mineral;
use Database\Seeders\MineralsSeeder;
use Database\Seeders\TaxonomySeeder;
use Livewire\Livewire;

function mineFixture(): array
{
    app(TaxonomySeeder::class)->run();
    app(MineralsSeeder::class)->run();
    $district = District::firstOrCreate(['slug' => 'kasese'], ['name' => 'Kasese']);

    return [$district, Mineral::where('slug', 'copper')->firstOrFail()];
}

test('staff add a mine, cannot publish without consent, then publish; operator and coordinates show only when agreed', function () {
    [$district, $copper] = mineFixture();
    $staff = userWithRole(Role::Staff);

    $c = Livewire::actingAs($staff)->test(Mines::class)->call('create')
        ->set('form.name', 'Kilembe East Pit')->set('form.district_id', $district->id)->set('form.minerals', [(string) $copper->id])
        ->set('form.operator', 'Kilembe Mines Ltd')->set('form.latitude', '0.2012')->set('form.longitude', '30.0110')
        ->call('save')->assertHasNoErrors();
    $mine = Mine::sole();
    $c->call('publish')->assertHasErrors('mine');
    expect($mine->fresh()->isPublic())->toBeFalse();
    $this->get(route('mines.show', $mine))->assertNotFound();

    $c->set('form.consent_by', 'Jane Atuhaire')->set('form.consent_role', 'Licence holder')->set('form.consent_on', now()->subDay()->toDateString())
        ->set('form.consent_method', 'letter')->call('save')->call('publish')->assertHasNoErrors();
    expect($mine->fresh()->isPublic())->toBeTrue();

    auth()->forgetGuards();
    $this->get(route('mines.show', $mine))->assertOk()->assertSee('Kilembe East Pit')->assertSee('Copper')
        ->assertDontSee('Kilembe Mines Ltd')->assertDontSee('0.2012')->assertSee('District only');
    $this->get(route('mines.index'))->assertSee('Kilembe East Pit');
    Livewire::test(Browse::class)->set('mineral', 'gold')->assertDontSee('Kilembe East Pit');

    $mine->update(['show_operator' => true, 'show_coordinates' => true]);
    $this->get(route('mines.show', $mine))->assertSee('Kilembe Mines Ltd')->assertSee('0.2012');
    expect(AuditLog::where('action', 'mine.published')->exists())->toBeTrue();
});

test('withdrawing consent takes the mine down, clears coordinates and unlinks listings', function () {
    [$district, $copper] = mineFixture();
    $staff = userWithRole(Role::Staff);
    $mine = Mine::create(['name' => 'Bukonzo Reef', 'district_id' => $district->id, 'latitude' => 0.3, 'longitude' => 30.1, 'show_coordinates' => true,
        'consent_by' => 'Owner', 'consent_on' => now()->subMonth(), 'consent_method' => 'email', 'published_at' => now()]);
    $mine->minerals()->attach($copper);
    $listing = settingsListing();
    $listing->update(['district_id' => $district->id]);

    $c = Livewire::actingAs($staff)->test(Mines::class)->call('open', $mine->id)->set('linked', [(string) $listing->id])->call('saveLinks');
    expect($listing->fresh()->mine_id)->toBe($mine->id);
    $this->get(route('marketplace.show', $listing->slug))->assertSee('Bukonzo Reef');

    $c->set('withdrawNote', 'Owner phoned on 18 Dec to withdraw.')->call('withdrawConsent')->assertHasNoErrors();
    $mine->refresh();
    expect($mine->isPublic())->toBeFalse()->and($mine->latitude)->toBeNull()->and($listing->fresh()->mine_id)->toBeNull();
    $this->get(route('mines.show', $mine))->assertNotFound();
});

test('people without the mines permission cannot open the register screen', function () {
    Livewire::actingAs(userWithRole(Role::Client))->test(Mines::class)->assertForbidden();
});
