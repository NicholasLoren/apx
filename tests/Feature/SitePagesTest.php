<?php

use App\Livewire\Consultations\RequestForm;
use App\Livewire\Marketplace\Browse;
use App\Models\County;
use App\Models\District;
use App\Support\HomeContent;
use App\Support\Settings\Settings;
use Database\Seeders\MineralsSeeder;
use Database\Seeders\PagesSeeder;
use Livewire\Livewire;

function kasese(): District
{
    $district = District::create(['slug' => 'kasese', 'name' => 'Kasese']);
    County::create(['district_id' => $district->id, 'name' => 'Busongora County North']);
    app(MineralsSeeder::class)->run(); // links the inventory minerals to it (FR-22)

    return $district;
}

it('serves every public page server-side with its own title and canonical URL', function (string $path, string $h1) {
    kasese();

    $this->get($path)
        ->assertOk()
        ->assertSee('<h1', false)
        ->assertSee($h1)
        ->assertSee('<link rel="canonical" href="'.url(strtok($path, '?')), false)
        ->assertSee('<meta name="description"', false);
})->with([
    ['/atlas', 'Mineral atlas'],
    ['/atlas/copper', 'Copper'],
    ['/prices', 'Prices'],
    ['/districts', 'Districts'],
    ['/districts/kasese', 'Kasese district'],
    ['/marketplace', 'Marketplace'],
    ['/marketplace/cassiterite-tailings-120-t', 'Cassiterite tailings, 120 t'],
    ['/services', 'Services'],
    ['/services/core', 'Core services'],
    ['/services/governance', 'Corporate and governance'],
    ['/services/exploration-geology', 'Exploration geology'],
    ['/services/project-management', 'Project management'],
    ['/experts', 'Experts'],
    ['/specimens', 'Specimen catalogue'],
    ['/book', 'Book a consultation'],
    ['/about', 'About APXTRACT'],
    ['/privacy', 'Privacy notice'],
    ['/cookies', 'Cookies'],
    ['/terms', 'Terms of use'],
    // NFR-11: the pages added since.
    ['/suppliers', 'Equipment suppliers'],
    ['/mines', 'Mines register'],
    ['/news', 'Mineral news'],
    ['/help', 'Help Center'],
    ['/help/listing-media', 'Photos, videos and reports on a listing'],
    ['/standards', 'Standards we follow'],
    ['/search?q=copper', 'Search'],
]);

it('returns 404 for unknown slugs', function (string $path) {
    $this->get($path)->assertNotFound();
})->with(['/atlas/unobtainium', '/districts/atlantis', '/marketplace/nothing', '/services/magic']);

it('links the navigation to pages, not home-page anchors', function () {
    $html = $this->get('/about')->getContent();

    expect($html)->not->toMatch('/href="[^"]*#(atlas|market|services|experts|book|specimens)"/')
        ->toContain('href="'.route('atlas.index').'"')
        ->toContain('href="'.route('privacy').'"')
        ->toContain('aria-current="page"');
});

it('links each mineral to the districts that exist', function () {
    kasese();

    $this->get('/atlas/copper')
        ->assertSee('href="'.route('districts.show', 'kasese').'"', false)
        ->assertDontSee('Kotido'); // named in the inventory but not a district here: never shown as text (FR-22)
});

it('shows a district with its counties and recorded minerals', function () {
    kasese();

    $this->get('/districts/kasese')
        ->assertSee('Busongora County North')
        ->assertSee('Copper')
        ->assertSee('Cobalt');
});

it('renders the marketplace filters, which live in the URL (FR-45)', function () {
    $this->get('/marketplace?type=tailings')->assertOk()->assertSeeLivewire(Browse::class)->assertSee('wire:model.live="type"', false);
    $this->get('/marketplace?type=bogus&intent=nope')->assertOk(); // unknown values match nothing, never error
});

it('preselects the service on a service page and on /book', function () {
    $this->get('/services/regulatory-compliance-and-due-diligence')->assertSeeLivewire(RequestForm::class);
    $this->get('/services/licensing-and-compliance')->assertRedirect('/services/governance');

    Livewire::test(RequestForm::class, ['source' => 'book', 'preselect' => 'compliance'])->assertSet('service', 'compliance');
    Livewire::test(RequestForm::class, ['source' => 'book', 'preselect' => 'nonsense'])->assertSet('service', '');
});

it('states the retention periods the prune command applies', function () {
    config(['privacy.consultations_months' => 18, 'privacy.audit_network_days' => 60]);

    $this->get('/privacy')->assertSee('18 months')->assertSee('60 days');
});

it('gives every sample mineral, listing and service a unique slug', function () {
    foreach ([HomeContent::minerals(), HomeContent::listings(), HomeContent::deliveryServices()] as $rows) {
        $slugs = array_column($rows, 'slug');
        expect($slugs)->toHaveCount(count(array_unique($slugs)));
    }
});

it('names the privacy contact and, once appointed, the data protection officer from Settings (T-32)', function () {
    app(PagesSeeder::class)->run();
    $this->get('/privacy')->assertSee('privacy@apxtract.com')->assertDontSee('data protection officer is');

    app(Settings::class)->save(['general.privacy_email' => 'dp@example.test', 'general.dpo_name' => 'Jane Okello', 'general.dpo_email' => 'dpo@example.test']);
    $this->get('/privacy')->assertSee('dp@example.test')->assertSee('Our data protection officer is Jane Okello')->assertSee('mailto:dpo@example.test', false);
});
