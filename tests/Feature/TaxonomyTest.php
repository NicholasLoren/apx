<?php

use App\Enums\Region;
use App\Enums\Role;
use App\Livewire\Dashboard\Districts;
use App\Models\AuditLog;
use App\Models\District;
use App\Models\ListingType;
use App\Models\MineralGroup;
use Database\Seeders\TaxonomySeeder;
use Illuminate\Database\UniqueConstraintViolationException;

it('seeds the FRD mineral groups and listing types and can run twice', function () {
    app(TaxonomySeeder::class)->run();
    app(TaxonomySeeder::class)->run();

    expect(MineralGroup::orderBy('sort')->pluck('slug')->all())->toBe(array_keys(TaxonomySeeder::MINERAL_GROUPS))
        ->and(ListingType::orderBy('sort')->pluck('slug')->all())->toBe(array_keys(TaxonomySeeder::LISTING_TYPES));
});

it('keeps an admin-edited name when the seeder runs again', function () {
    app(TaxonomySeeder::class)->run();
    ListingType::where('slug', 'ore')->update(['name' => 'Ore and concentrate']);

    app(TaxonomySeeder::class)->run();

    expect(ListingType::where('slug', 'ore')->value('name'))->toBe('Ore and concentrate');
});

it('stores districts with a region and a unique slug', function () {
    $district = District::create(['slug' => 'kasese', 'name' => 'Kasese', 'region' => Region::Western, 'latitude' => 0.1833, 'longitude' => 30.0833]);

    expect($district->fresh()->region)->toBe(Region::Western)
        ->and($district->getRouteKey())->toBe('kasese');

    District::create(['slug' => 'kasese', 'name' => 'Kasese 2', 'region' => Region::Western]);
})->throws(UniqueConstraintViolationException::class);

it('lets admins correct a district and keeps addresses unique (FR-120)', function () {
    $this->seed(TaxonomySeeder::class);
    $a = District::firstOrCreate(['slug' => 'kasese'], ['name' => 'Kasese', 'region' => 'western']);
    District::firstOrCreate(['slug' => 'kabarole'], ['name' => 'Kabarole', 'region' => 'western']);
    $admin = userWithRole(Role::Admin);

    Livewire\Livewire::actingAs($admin)->test(Districts::class)->call('open', $a->id)
        ->set('form.slug', 'kabarole')->call('save')->assertHasErrors('form.slug')
        ->set('form.slug', 'kasese')->set('form.name', 'Kasese District')->set('form.latitude', '0.18')->set('form.longitude', '30.08')->call('save')->assertHasNoErrors();
    expect($a->fresh()->name)->toBe('Kasese District')->and(AuditLog::where('action', 'district.updated')->exists())->toBeTrue();
    $this->get(route('districts.show', 'kasese'))->assertSee('Kasese District');

    Livewire\Livewire::actingAs(userWithRole(Role::Staff))->test(Districts::class)->assertForbidden();
});
