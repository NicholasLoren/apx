<?php

use App\Models\County;
use App\Models\District;
use App\Models\Village;
use Database\Seeders\UgandaLocationsSeeder;

function seedLocations(): void
{
    $seeder = app(UgandaLocationsSeeder::class);
    $seeder->dataPath = base_path('tests/Fixtures/uganda-geo');
    $seeder->run();
}

it('seeds the full tree by source id', function () {
    seedLocations();

    $village = Village::where('source_id', 50)->first();

    expect($village->parish->subCounty->county->district->slug)->toBe('kasese')
        ->and(District::firstWhere('slug', 'kasese')->subCounties()->pluck('sub_counties.name')->all())->toBe(['Bwera']);
});

it('skips a unit whose parent is missing', function () {
    seedLocations();

    expect(County::where('name', 'Orphan County')->exists())->toBeFalse();
});

it('can run twice and keeps staff changes', function () {
    seedLocations();

    // D-13: a new district is created and a county moves into it.
    $kassanda = District::create(['slug' => 'kassanda', 'name' => 'Kassanda']);
    County::where('source_id', 21)->update(['district_id' => $kassanda->id, 'name' => 'Kassanda County']);

    seedLocations();

    $county = County::firstWhere('source_id', 21);

    expect(District::count())->toBe(3)
        ->and(Village::count())->toBe(2)
        ->and($county->district->is($kassanda))->toBeTrue()
        ->and($county->name)->toBe('Kassanda County');
});

it('cleans upper-case names and keeps roman numerals', function (string $raw, string $clean) {
    expect(UgandaLocationsSeeder::cleanName($raw))->toBe($clean);
})->with([
    ['KISENYI  II', 'Kisenyi II'],
    ['AREMBWOLA  NORTH', 'Arembwola North'],
    ['Abim Town Council', 'Abim Town Council'],
    [' Mpondwe  Cell ', 'Mpondwe Cell'],
]);
