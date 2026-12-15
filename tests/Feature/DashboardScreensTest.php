<?php

use App\Enums\ListingStatus;
use App\Enums\Role;
use App\Livewire\Dashboard\Listings;
use App\Livewire\Dashboard\Moderation;
use App\Livewire\Dashboard\Palette;
use App\Models\District;
use App\Models\Listing;
use App\Models\ListingType;
use App\Models\Mineral;
use App\Models\User;
use App\Support\Auditor;
use App\Support\Dashboard\Menu;
use App\Support\Dashboard\Overview;
use Database\Seeders\MineralsSeeder;
use Database\Seeders\TaxonomySeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('public');
    Notification::fake();
    seedRoles();
    app(TaxonomySeeder::class)->run();
    app(MineralsSeeder::class)->run();
    District::forceCreate(['name' => 'Kasese', 'slug' => 'kasese']);
});

function screenListing(User $owner, ListingStatus $status, string $title = 'Copper sulphide ore, 40 t lot', string $type = 'ore', array $attrs = []): Listing
{
    $listing = Listing::create($attrs + [
        'owner_id' => $owner->id,
        'listing_type_id' => ListingType::where('slug', $type)->value('id'),
        'district_id' => District::value('id'),
        'title' => $title,
        'body' => str_repeat('Chalcopyrite ore stockpiled at the portal, sampled in March. ', 3),
        'price_minor' => 290000, 'currency' => 'USD', 'price_unit' => 't',
    ]);
    $listing->syncIntents(['sale']);
    $listing->minerals()->sync(Mineral::where('slug', 'copper')->pluck('id'));
    $listing->forceFill(['status' => $status, 'submitted_at' => now()->subHours(30), 'published_at' => $status === ListingStatus::Approved ? now() : null])->save();

    return $listing;
}

it('heads the team overview with the waiting work and the oldest item against its target', function () {
    $staff = userWithRole(Role::Staff);
    screenListing(userWithRole(Role::Lister), ListingStatus::Pending);

    $tiles = collect(Overview::tiles($staff))->keyBy('key');
    expect($tiles['moderation']['count'])->toBe(1)
        ->and($tiles['moderation']['late'])->toBeTrue()
        ->and(Overview::headline($tiles->all()))->toContain('past target');

    $this->actingAs($staff)->get('/dashboard')->assertOk()
        ->assertSee('Listings to review')->assertSee('Work in and out, last 14 days')->assertSee('Show as a table');
});

it('counts work in and out per day from the audit log', function () {
    $staff = userWithRole(Role::Staff);
    $listing = screenListing(userWithRole(Role::Lister), ListingStatus::Pending);
    app(Auditor::class)->record('listing.submitted', $listing);
    app(App\Support\Marketplace\Listings::class)->approve($staff, $listing);

    $today = collect(Overview::flow($staff))->last();
    expect($today['in'])->toBe(1)->and($today['out'])->toBe(1)
        ->and(Overview::flowSummary(Overview::flow($staff)))->toContain('held steady');
});

it('puts screens that are not built yet under Coming later with their phase', function () {
    $menu = collect(Menu::for(userWithRole(Role::Admin)))->keyBy('group');

    expect(collect($menu['Coming later']['items'])->pluck('phase', 'key')->all())->toMatchArray(['kyc' => 'P3', 'orders' => 'P4', 'payments' => 'P5'])
        ->and(collect($menu['Coming later']['items'])->pluck('url')->filter())->toBeEmpty();
});

it('searches only the records a person may see from the palette', function () {
    $lister = userWithRole(Role::Lister);
    $other = userWithRole(Role::Lister);
    screenListing($lister, ListingStatus::Draft, 'Wolframite concentrate, 8 t');
    screenListing($other, ListingStatus::Draft, 'Wolframite tailings, 90 t');

    Livewire::actingAs($lister)->test(Palette::class)->set('q', 'wolf')
        ->assertSee('Wolframite concentrate')->assertDontSee('Wolframite tailings');

    Livewire::actingAs(userWithRole(Role::Admin))->test(Palette::class)->set('q', 'wolf')
        ->assertSee('Wolframite concentrate')->assertSee('Wolframite tailings');

    $client = userWithRole(Role::Client);
    $client->update(['name' => 'Wolf Client']);
    Livewire::actingAs($lister)->test(Palette::class)->set('q', 'wolf')->assertDontSee('Wolf Client');
});

it('filters listings by type with counts and trashes only the selected rows the person may delete', function () {
    $lister = userWithRole(Role::Lister);
    $mine = screenListing($lister, ListingStatus::Draft, 'Copper sulphide ore, 40 t lot');
    $tailings = screenListing($lister, ListingStatus::Draft, 'Cassiterite tailings, 120 t', 'tailings');
    $theirs = screenListing(userWithRole(Role::Lister), ListingStatus::Draft, 'Someone else’s tailings, 5 t', 'tailings');

    Livewire::actingAs($lister)->test(Listings::class)
        ->assertSee('Copper sulphide ore')->assertSee('Cassiterite tailings')->assertDontSee('Someone else')
        ->set('types', ['tailings'])->assertSee('Cassiterite tailings')->assertDontSee('Copper sulphide ore')
        ->call('clearFilters')
        ->set('selected', [$mine->id, $theirs->id])->call('trashSelected')
        ->assertSee('1 listing moved to the trash');

    expect($mine->fresh()->trashed())->toBeTrue()
        ->and($theirs->fresh()->trashed())->toBeFalse()
        ->and($tailings->fresh()->trashed())->toBeFalse();
});

it('opens the next listing after a decision and flags contact details', function () {
    $staff = userWithRole(Role::Staff);
    $lister = userWithRole(Role::Lister);
    $first = screenListing($lister, ListingStatus::Pending, 'Copper sulphide ore, 40 t lot');
    $second = screenListing($lister, ListingStatus::Pending, 'Wolframite concentrate, 8 t', attrs: ['body' => str_repeat('Call me on +256 772 123 456 or mail ore@example.com today. ', 2)]);
    $second->forceFill(['submitted_at' => now()->subHour()])->save();

    expect(Moderation::flags($second))->toContain('The text contains an email address.', 'The text contains what looks like a phone number.')
        ->and(Moderation::flags($first))->toBe(['Still missing: at least one photo.']);

    Livewire::actingAs($staff)->test(Moderation::class)
        ->assertSee($first->title)->assertSee('3 flags')
        ->call('approve', $first->id)->assertSet('viewing', $second->id)
        ->call('decide', 'reject')->set('reason', 'Remove phone numbers, emails and links from the text.')->call('confirm')
        ->assertHasNoErrors()->assertSee('The queue is empty');

    expect($second->fresh()->status)->toBe(ListingStatus::Rejected);
});
