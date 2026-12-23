<?php

use App\Models\District;
use App\Models\Page;
use Database\Seeders\MineralsSeeder;
use Database\Seeders\PagesSeeder;

/** FR-23: the district map, and the consent it waits for (D-17). */
function mapDistricts(): void
{
    District::create(['slug' => 'kasese', 'name' => 'Kasese', 'latitude' => 0.18, 'longitude' => 30.08]);
    District::create(['slug' => 'kitgum', 'name' => 'Kitgum', 'latitude' => 3.3, 'longitude' => 32.9]);
    District::create(['slug' => 'kotido', 'name' => 'Kotido']); // no centre yet: left off the map
    app(MineralsSeeder::class)->run();
}

function mapCookie(bool $maps): string
{
    return json_encode(['v' => config('privacy.consent.version'), 'analytics' => false, 'marketing' => false, 'maps' => $maps, 'at' => now()->toIso8601String()]);
}

it('puts a marker on each district with a centre and lists them for everyone', function () {
    mapDistricts();

    $this->get('/atlas')->assertOk()
        ->assertSee('Map of districts')
        ->assertSee('2 districts on the map')
        ->assertSee('href="'.route('districts.show', 'kasese').'"', false)
        ->assertSee('href="'.route('districts.show', 'kitgum').'"', false)
        ->assertDontSee('href="'.route('districts.show', 'kotido').'"', false)
        ->assertSee('href="'.route('atlas.show', 'graphite').'"', false);

    // On a mineral page, only its own districts.
    $this->get('/atlas/graphite')->assertSee('1 district on the map')
        ->assertDontSee('href="'.route('districts.show', 'kasese').'"', false);
    // With a district chosen, that one is marked for the map.
    $this->get('/atlas?district=kasese')->assertSee('\\u0022selected\\u0022:true', false);
});

it('loads nothing from OpenStreetMap until maps are allowed', function () {
    mapDistricts();

    $this->get('/atlas')->assertSee('The map uses images from OpenStreetMap')->assertSee('Show the map')
        ->assertDontSee('tile.openstreetmap.org');

    $allowed = $this->withUnencryptedCookie('apx_consent', mapCookie(true))->get('/atlas')->getContent();
    expect($allowed)->toMatch('/<div x-show="! allowed"\s+style="display: none"/')
        ->and($allowed)->toMatch('/, true, (JSON\.parse\(.*\)|\{.*\})\)" x-intersect/');

    $refused = $this->withUnencryptedCookie('apx_consent', mapCookie(false))->get('/atlas')->getContent();
    expect($refused)->not->toMatch('/<div x-show="! allowed"\s+style="display: none"/');
});

it('names OpenStreetMap on the cookies page and in the privacy notice', function () {
    app(PagesSeeder::class)->run();

    expect(Page::where('slug', 'cookies')->value('body'))->toContain('| Maps |')->toContain('OpenStreetMap Foundation')
        ->and(Page::where('slug', 'privacy')->value('body'))->toContain('The OpenStreetMap Foundation, only if you allow maps');
    $this->get('/cookies')->assertSee('OpenStreetMap Foundation privacy policy');
});
