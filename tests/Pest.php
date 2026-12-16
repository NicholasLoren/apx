<?php

use App\Enums\ListingStatus;
use App\Enums\Role;
use App\Models\District;
use App\Models\Listing;
use App\Models\ListingType;
use App\Models\User;
use Database\Seeders\MineralsSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\TaxonomySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)
    ->in('Unit');

function seedRoles(): void
{
    // Run the seeder directly: db:seed asks for confirmation in production-env tests.
    app(RolesAndPermissionsSeeder::class)->run();
}

function userWithRole(Role $role, bool $verified = true): User
{
    seedRoles();

    $user = User::factory()->create($verified ? [] : ['email_verified_at' => null]);
    $user->assignRole($role->value);

    return $user;
}

/** An approved ore listing by a new lister, for tests that need one. */
function settingsListing(string $title = 'Copper sulphide ore, 40 t lot'): Listing
{
    app(TaxonomySeeder::class)->run();
    app(MineralsSeeder::class)->run();
    $district = District::firstOrCreate(['slug' => 'kasese'], ['name' => 'Kasese']);
    $listing = Listing::create([
        'owner_id' => userWithRole(Role::Lister)->id, 'listing_type_id' => ListingType::where('slug', 'ore')->value('id'),
        'district_id' => $district->id, 'title' => $title, 'body' => str_repeat('Chalcopyrite ore stockpiled at the portal. ', 3),
        'price_minor' => 290000, 'currency' => 'USD', 'price_unit' => 't',
    ]);
    $listing->forceFill(['status' => ListingStatus::Approved, 'published_at' => now()])->save();

    return $listing;
}
