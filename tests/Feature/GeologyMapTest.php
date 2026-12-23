<?php

use App\Enums\Role;
use App\Livewire\Dashboard\GeoFeatures;
use App\Models\AuditLog;
use App\Models\District;
use App\Models\GeoFeature;
use App\Models\ListingType;
use App\Models\Mineral;
use App\Models\Page;
use App\Support\Settings\Settings;
use Database\Seeders\MineralsSeeder;
use Database\Seeders\PagesSeeder;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

/** FR-24 cited geology layers, FR-25 the cadastre link. */
function geologyBase(): void
{
    District::create(['slug' => 'kasese', 'name' => 'Kasese', 'latitude' => 0.18, 'longitude' => 30.08]);
    app(MineralsSeeder::class)->run();
}

it('links the official cadastre from the atlas, mines and claim listings, and admins can change it', function () {
    geologyBase();
    $this->get('/atlas')->assertOk()->assertSee('https://dgsmportal.minerals.go.ug/', false)->assertSee('does not confirm licence status');

    $listing = settingsListing();
    $this->get(route('marketplace.show', $listing->slug))->assertDontSee('dgsmportal');
    $listing->update(['listing_type_id' => ListingType::where('slug', 'claim-or-property')->value('id')]);
    $this->get(route('marketplace.show', $listing->slug))->assertSee('https://dgsmportal.minerals.go.ug/', false);

    app(Settings::class)->save(['maps.cadastre_url' => 'https://cadastre.example.test/', 'maps.cadastre_name' => 'Test register']);
    $this->get('/atlas')->assertSee('https://cadastre.example.test/', false)->assertSee('Test register');
    app(Settings::class)->save(['maps.cadastre_url' => '']);
    $this->get('/atlas')->assertDontSee('does not confirm licence status');
});

it('shows only published, cited geology points, with their source, on the atlas map', function () {
    geologyBase();
    $copper = Mineral::where('slug', 'copper')->first();
    GeoFeature::create(['layer' => 'deposit', 'name' => 'Kilembe', 'mineral_id' => $copper->id, 'district_id' => District::first()->id, 'grade' => '1.98% Cu',
        'latitude' => 0.2, 'longitude' => 30.0, 'source' => 'DGSM mineral database', 'source_date' => '2024-06-30']);
    GeoFeature::create(['layer' => 'occurrence', 'name' => 'Hidden showing', 'commodity' => 'Beryl',
        'latitude' => 1.2, 'longitude' => 31.0, 'source' => 'DGSM', 'source_date' => '2024-06-30', 'published' => false]);

    $this->get('/atlas')->assertSee('1 geology point')->assertSee('Kilembe')->assertSee('1.98% Cu')->assertSee('DGSM mineral database')->assertDontSee('Hidden showing');
    $this->get('/atlas/copper')->assertSee('Kilembe');
    $this->get('/atlas/gold')->assertDontSee('Kilembe');
});

it('adds map-server layers only when an admin sets them, and says so before maps load', function () {
    geologyBase();
    $this->get('/atlas')->assertDontSee('Geology (map server)');
    app(Settings::class)->save(['maps.geology_wms_url' => 'https://maps.example.test/wms', 'maps.geology_wms_layers' => 'geology', 'maps.geology_attribution' => 'Geology © DGSM']);
    $this->get('/atlas')->assertSee('Geology (map server)')->assertSee('map servers of the geology layers');
});

it('lets staff with minerals.update add, import and remove cited points; others only look', function () {
    geologyBase();
    $staff = userWithRole(Role::Admin);
    Livewire::actingAs($staff)->test(GeoFeatures::class)
        ->call('create')->set('form.name', 'Nameless')->set('form.latitude', '9')->set('form.longitude', '30')->call('save')
        ->assertHasErrors(['form.latitude', 'form.source', 'form.source_date'])
        ->set('form.latitude', '0.3')->set('form.source', 'DGSM')->set('form.source_date', '2024-01-01')->call('save')->assertHasNoErrors();
    expect(GeoFeature::where('name', 'Nameless')->exists())->toBeTrue();

    $csv = "layer,name,commodity,district,type,grade,resource,latitude,longitude,source,source_date\n"
        ."deposit,Sukulu,Phosphates,Kasese,Carbonatite,13% P2O5,230 Mt,0.65,34.1,,\n"
        ."occurrence,No place,Gold,,,,,,,DGSM,2024\n"
        ."occurrence,Far away,Gold,,,,,10,40,DGSM,2024\n";
    Livewire::actingAs($staff)->test(GeoFeatures::class)
        ->set('file', UploadedFile::fake()->createWithContent('points.csv', $csv))->set('importSource', 'DGSM 2024 edition')->set('importDate', '2024-05-01')
        ->call('import')->assertHasNoErrors()->assertSet('importErrors', ['Row 2: no latitude and longitude', 'Row 3: the point is outside Uganda']);
    $sukulu = GeoFeature::where('name', 'Sukulu')->first();
    expect($sukulu->mineral?->slug)->toBe('phosphates')->and($sukulu->district?->slug)->toBe('kasese')
        ->and($sukulu->source)->toBe('DGSM 2024 edition')->and($sukulu->resource)->toBe('230 Mt');

    $geojson = json_encode(['type' => 'FeatureCollection', 'features' => [
        ['type' => 'Feature', 'geometry' => ['type' => 'Point', 'coordinates' => [30.1, 0.4]], 'properties' => ['layer' => 'occurrences', 'name' => 'Kitaka', 'commodity' => 'Gold', 'source' => 'DGSM', 'source_date' => '2023-12-31']],
    ]]);
    Livewire::actingAs($staff)->test(GeoFeatures::class)
        ->set('file', UploadedFile::fake()->createWithContent('points.geojson', $geojson))->set('replace', true)->call('import')->assertHasNoErrors();
    expect(GeoFeature::pluck('name')->all())->toBe(['Kitaka']);
    expect(AuditLog::where('action', 'geology.imported')->count())->toBe(2);

    $client = userWithRole(Role::Client);
    $this->actingAs($client)->get(route('dashboard.geology'))->assertForbidden();
    $analyst = userWithRole(Role::Analyst);
    if ($analyst->can('minerals.browse') && ! $analyst->can('minerals.update')) {
        Livewire::actingAs($analyst)->test(GeoFeatures::class)->assertSee('Kitaka')->call('create')->assertForbidden();
    }
});

it('ships the map Help articles and fills in the cadastre name', function () {
    app(PagesSeeder::class)->run();
    expect(Page::where('slug', 'atlas-map')->exists())->toBeTrue()->and(Page::where('slug', 'team-geology-map')->exists())->toBeTrue();
    $this->get('/help/atlas-map')->assertOk()->assertSee('Uganda Mining Cadastre Portal (DGSM)')->assertSee('https://dgsmportal.minerals.go.ug/', false);
});
