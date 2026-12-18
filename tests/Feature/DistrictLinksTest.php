<?php

use App\Enums\ListingStatus;
use App\Enums\Role;
use App\Livewire\Dashboard\Atlas;
use App\Models\District;
use App\Models\Mineral;
use App\Support\HomeContent;
use Database\Seeders\MineralsSeeder;
use Livewire\Livewire;

/** FR-20, FR-22: minerals link to canonical districts; pages read the links. */
function districts(string ...$names): array
{
    return array_map(fn ($n) => District::firstOrCreate(['slug' => Str::slug($n)], ['name' => $n]), $names);
}

it('links inventory minerals to districts once, and leaves staff edits alone', function () {
    [$kasese, $kasanda] = districts('Kasese', 'Kasanda');
    app(MineralsSeeder::class)->run();

    expect(Mineral::where('slug', 'copper')->first()->districts->pluck('name')->all())->toBe(['Kasese'])
        ->and(Mineral::where('slug', 'gold')->first()->districts->pluck('name')->all())->toBe(['Kasanda'])
        ->and($kasese->minerals()->pluck('slug')->sort()->values()->all())->toBe(['cobalt', 'copper']);

    // Staff clear copper's districts: a later seed does not put them back.
    $analyst = userWithRole(Role::Analyst);
    Livewire::actingAs($analyst)->withQueryParams(['mineral' => 'copper'])->test(Atlas::class)
        ->assertSet('form.districts', [(string) $kasese->id])
        ->set('form.districts', [])->call('save')->assertHasNoErrors();
    app(MineralsSeeder::class)->run();

    expect(Mineral::where('slug', 'copper')->first()->districts)->toBeEmpty();
    expect(array_column(HomeContent::mineralsIn('kasese'), 'slug'))->toBe(['cobalt']);
    $this->get('/districts/kasese')->assertSee('minerals recorded here (Cobalt)');
});

it('filters the atlas by district and offers only districts with minerals', function () {
    districts('Kasese', 'Kitgum', 'Wakiso');
    app(MineralsSeeder::class)->run();

    $this->get('/atlas?district=kitgum')->assertOk()
        ->assertSee('1 of 14 minerals recorded in Kitgum')
        ->assertSee('Graphite')->assertDontSee('data-mineral="Copper"', false);

    $this->get('/atlas')->assertSee('<option value="kasese"', false)->assertDontSee('<option value="wakiso"', false);
    $this->get('/atlas?district=atlantis')->assertOk()->assertSee('data-mineral="Copper"', false); // unknown: no filter
});

it('drops the cached names when a district is renamed', function () {
    [$kasese] = districts('Kasese');
    app(MineralsSeeder::class)->run();
    $this->get('/atlas/cobalt')->assertSee('Kasese');

    $kasese->update(['name' => 'Kasese City']);

    $this->get('/atlas/cobalt')->assertSee('Kasese City');
});

it('shows approved listings on the district and mineral pages, never drafts', function () {
    $listing = settingsListing('Kilembe copper ore, 12 t stockpile');
    $listing->minerals()->sync([Mineral::where('slug', 'copper')->value('id')]);
    $draft = settingsListing('Draft copper ore lot, not yet checked');
    $draft->forceFill(['status' => ListingStatus::Draft, 'published_at' => null])->save();
    HomeContent::forgetAtlas();

    $this->get('/districts/kasese')->assertSee('Kilembe copper ore, 12 t stockpile')
        ->assertDontSee('Draft copper ore lot')
        ->assertDontSee('Cassiterite tailings, 120 t'); // samples go once a real listing is approved
    $this->get('/atlas/copper')->assertSee('Kilembe copper ore, 12 t stockpile');
    $this->get('/atlas/tin')->assertSee('No tin (cassiterite) listings yet.');
});
