<?php

use App\Enums\ListingStatus;
use App\Models\Mineral;
use Database\Seeders\MineralsSeeder;
use Database\Seeders\TaxonomySeeder;

beforeEach(function () {
    app(TaxonomySeeder::class)->run();
    app(MineralsSeeder::class)->run();
    Mineral::query()->update(['published' => true]);
});

test('the header has a search entry and the page searches across types', function () {
    $this->get(route('home'))->assertSee('action="'.route('search').'"', false);
    $this->get(route('search', ['q' => 'copper']))->assertOk()->assertSee('Minerals')->assertSee(route('atlas.show', 'copper'));
});

test('trade names find their mineral', function (string $q, string $slug) {
    $this->get(route('search', ['q' => $q]))->assertOk()->assertSee(route('atlas.show', $slug));
})->with([
    ['coltan', 'columbite-tantalite'],
    ['wolfram', 'tungsten'],
    ['cassiterite', 'tin'],
]);

test('a near-miss spelling is corrected', function () {
    $this->get(route('search', ['q' => 'casiterite']))->assertOk()->assertSee('Also showing results for')->assertSee(route('atlas.show', 'tin'));
});

test('type filters narrow results, and drafts never show', function () {
    $listing = settingsListing('Copper oxide ore, 12 t');
    $listing->forceFill(['status' => ListingStatus::Draft])->save();
    $this->get(route('search', ['q' => 'copper', 'type' => 'minerals']))->assertOk()->assertSee(route('atlas.show', 'copper'))->assertDontSee('Copper oxide ore');
    $this->get(route('search', ['q' => 'copper oxide']))->assertDontSee('Copper oxide ore');
    $this->get(route('search', ['q' => '%']))->assertOk();
});
