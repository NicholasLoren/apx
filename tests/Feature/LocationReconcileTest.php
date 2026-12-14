<?php

use App\Enums\Region;
use App\Models\County;
use App\Models\District;
use App\Models\SubCounty;
use Database\Seeders\UgandaLocationsSeeder;

it('retires stale duplicate counties, creates newer districts and sets regions (T-23)', function () {
    $kiruhura = District::create(['name' => 'Kiruhura', 'slug' => 'kiruhura', 'source_id' => 93]);
    $kazo = District::create(['name' => 'Kazo', 'slug' => 'kazo', 'source_id' => 132]);
    $arua = District::create(['name' => 'Arua', 'slug' => 'arua', 'source_id' => 2]);
    $stale = County::create(['name' => 'Kazo County', 'district_id' => $kiruhura->id, 'source_id' => 229]);
    $kept = County::create(['name' => 'Kazo County', 'district_id' => $kazo->id, 'source_id' => 307]);
    SubCounty::create(['name' => 'Burunga', 'county_id' => $stale->id, 'source_id' => 9001]);
    SubCounty::create(['name' => 'Burunga', 'county_id' => $kept->id, 'source_id' => 9002]);
    $terego = County::create(['name' => 'Terego East County', 'district_id' => $arua->id, 'source_id' => 5]);

    $this->artisan('apx:locations:reconcile')->assertSuccessful();

    expect(County::find($stale->id))->toBeNull()
        ->and(SubCounty::where('source_id', 9001)->exists())->toBeFalse()
        ->and(SubCounty::where('source_id', 9002)->exists())->toBeTrue()
        ->and($terego->fresh()->district->name)->toBe('Terego')
        ->and(District::firstWhere('name', 'Terego')->region)->toBe(Region::Northern)
        ->and($kazo->fresh()->region)->toBe(Region::Western);
    $this->assertDatabaseHas('audit_logs', ['action' => 'location.county_retired']);

    $this->artisan('apx:locations:reconcile')->expectsOutputToContain('0')->assertSuccessful();
    expect(District::count())->toBe(4);
});

it('never re-imports a retired county', function () {
    $dir = sys_get_temp_dir().'/apx-geo-'.uniqid();
    mkdir($dir);
    file_put_contents("$dir/districts.json", json_encode([['id' => '93', 'name' => 'Kiruhura']]));
    file_put_contents("$dir/counties.json", json_encode([['id' => '229', 'name' => 'Kazo County', 'district' => '93'], ['id' => '230', 'name' => 'Nyabushozi County', 'district' => '93']]));
    foreach (['sub_counties', 'parishes', 'villages'] as $f) {
        file_put_contents("$dir/$f.json", '[]');
    }

    $seeder = new UgandaLocationsSeeder;
    $seeder->dataPath = $dir;
    $seeder->run();

    expect(County::pluck('source_id')->all())->toBe([230]);
});
