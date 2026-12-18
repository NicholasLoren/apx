<?php

use App\Enums\ListingStatus;
use App\Enums\Role;
use App\Jobs\RunExport;
use App\Livewire\Dashboard\ConsultationRecord;
use App\Livewire\Dashboard\Consultations;
use App\Livewire\Dashboard\Invitations;
use App\Livewire\Dashboard\ListingRecord;
use App\Livewire\Dashboard\Listings;
use App\Livewire\Dashboard\Moderation;
use App\Livewire\Dashboard\Palette;
use App\Livewire\Dashboard\Trash;
use App\Livewire\Dashboard\UserRecord;
use App\Livewire\Dashboard\Users;
use App\Models\AuditLog;
use App\Models\Consultation;
use App\Models\District;
use App\Models\Export;
use App\Models\Listing;
use App\Models\ListingType;
use App\Models\Mineral;
use App\Models\User;
use App\Notifications\ExportReady;
use App\Support\Auditor;
use App\Support\Dashboard\Menu;
use App\Support\Dashboard\Overview;
use Database\Seeders\MineralsSeeder;
use Database\Seeders\TaxonomySeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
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

    expect(collect($menu['Coming later']['items'])->pluck('phase', 'key')->all())->toMatchArray(['payments' => 'P5'])
        ->and(collect($menu['Coming later']['items'])->pluck('url')->filter())->toBeEmpty()
        // Orders and KYC checks are built (FR-73, FR-112): they sit under Work.
        ->and(collect($menu['Work']['items'])->pluck('url', 'key')->get('orders'))->toBe(route('dashboard.orders'))
        ->and(collect($menu['Work']['items'])->pluck('url', 'key')->get('kyc'))->toBe(route('dashboard.kyc'));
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
        ->assertDispatched('toast', fn ($e, $p) => str_starts_with($p['message'], '1 listing moved to the trash') && $p['undo'] !== null);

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
        ->and(Moderation::flags($first))->toBe(['Still missing: at least one photo, how buyers can pay, how the goods change hands.']); // ore needs trading terms (FR-48)

    Livewire::actingAs($staff)->test(Moderation::class)
        ->assertSee($first->title)->assertSee('3 flags')
        ->call('approve', $first->id)->assertSet('viewing', $second->id)
        ->call('decide', 'reject')->set('reason', 'Remove phone numbers, emails and links from the text.')->call('confirm')
        ->assertHasNoErrors()->assertSee('The queue is empty');

    expect($second->fresh()->status)->toBe(ListingStatus::Rejected);
});

it('undoes a move to the trash from the toast, for two minutes only', function () {
    $lister = userWithRole(Role::Lister);
    $listing = screenListing($lister, ListingStatus::Draft);

    $page = Livewire::actingAs($lister)->test(Listings::class)->call('trash', $listing->id);
    expect($listing->fresh()->trashed())->toBeTrue();
    $page->call('undo')->assertDispatched('toast', message: 'Restored.');
    expect($listing->fresh()->trashed())->toBeFalse();

    $page->call('trash', $listing->id);
    $this->travel(3)->minutes();
    $page->call('undo')->assertStatus(410);
    expect($listing->fresh()->trashed())->toBeTrue();
});

it('cannot undo by setting the undo list from the browser', function () {
    $lister = userWithRole(Role::Lister);
    $theirs = screenListing(userWithRole(Role::Lister), ListingStatus::Draft);
    $theirs->delete();

    Livewire::actingAs($lister)->test(Listings::class)->set('undoable', [$theirs->id]);
})->throws(CannotUpdateLockedPropertyException::class);

it('selects every row that matches across pages, and sorts from the heading menu', function () {
    $lister = userWithRole(Role::Lister);
    foreach (range(1, 12) as $i) {
        screenListing($lister, ListingStatus::Draft, "Ore lot {$i}");
    }
    screenListing($lister, ListingStatus::Draft, 'Tailings heap', 'tailings');

    Livewire::actingAs($lister)->withQueryParams(['per' => 10, 'type' => ['ore']])->test(Listings::class)
        ->call('togglePage', Listing::where('title', 'like', 'Ore lot%')->orderByDesc('id')->limit(10)->pluck('id')->all())
        ->assertSee('Select all 12 that match')
        ->call('selectMatching')->assertCount('selected', 12)->assertSee('All 12 that match are selected')
        ->call('sortTo', 'title', 'desc')->assertSet('sort', 'title')->assertSet('dir', 'desc')
        ->call('sortTo', 'password', 'asc')->assertStatus(422);
});

it('lets the team take, step and hand out consultations', function () {
    $staff = userWithRole(Role::Staff);
    $admin = userWithRole(Role::Admin);
    $c = Consultation::create(['name' => 'Amina', 'email' => 'a@b.c', 'service' => 'geology', 'details' => 'Sampling at Kilembe', 'source' => 'test']);
    $d = Consultation::create(['name' => 'Okello', 'email' => 'o@b.c', 'service' => 'geology', 'details' => 'Licence renewal', 'source' => 'test']);

    Livewire::actingAs($staff)->test(Consultations::class)
        ->set('status', 'unassigned')->assertSee('Amina')->assertSee('Okello')
        ->call('assignToMe', $c->id)->assertDispatched('toast')
        ->call('advance', $c->id)
        ->assertSee('Okello')->assertDontSee('Sampling at Kilembe')
        ->call('advance', $c->id)->assertStatus(422);

    expect($c->fresh())->assigned_to->toBe($staff->id)->status->value->toBe('qualified');

    Livewire::actingAs($admin)->test(Consultations::class)
        ->set('selected', [$c->id, $d->id])->set('assignTo', (string) userWithRole(Role::Client)->id)->call('assignSelected')->assertHasErrors('assignTo')
        ->set('assignTo', (string) $admin->id)->call('assignSelected')->assertHasNoErrors();

    expect($d->fresh()->assigned_to)->toBe($admin->id);
});

it('approves in bulk only listings in review that are not the moderator\'s own', function () {
    $staff = userWithRole(Role::Staff);
    $theirs = screenListing(userWithRole(Role::Lister), ListingStatus::Pending);
    $mine = screenListing($staff, ListingStatus::Pending, 'My own ore');
    $draft = screenListing(userWithRole(Role::Lister), ListingStatus::Draft, 'Not submitted');

    Livewire::actingAs($staff)->test(Listings::class)->set('selected', [$theirs->id, $mine->id, $draft->id])->call('approveSelected')
        ->assertDispatched('toast', message: '1 listing approved and live.');

    expect($theirs->fresh()->status)->toBe(ListingStatus::Approved)
        ->and($mine->fresh()->status)->toBe(ListingStatus::Pending)
        ->and($draft->fresh()->status)->toBe(ListingStatus::Draft);

    Livewire::actingAs(userWithRole(Role::Lister))->test(Listings::class)->call('approveSelected')->assertForbidden();
});

it('adds and removes a role for the selected people, skipping those the admin may not manage', function () {
    $admin = userWithRole(Role::Admin);
    $grace = userWithRole(Role::Client);
    $other = userWithRole(Role::Admin);

    Livewire::actingAs($admin)->test(Users::class)
        ->set('selected', [$grace->id, $other->id])->set('bulkRole', 'lister')->call('saveBulkRoles')
        ->assertDispatched('toast', message: 'Lister added to 1 person.');
    expect($grace->fresh()->hasRole('lister'))->toBeTrue()->and($other->fresh()->hasRole('lister'))->toBeFalse();

    Livewire::actingAs($admin)->test(Users::class)
        ->set('selected', [$grace->id])->set('bulkMode', 'remove')->set('bulkRole', 'lister')->call('saveBulkRoles');
    expect($grace->fresh()->hasRole('lister'))->toBeFalse();

    Livewire::actingAs($admin)->test(Users::class)->set('status', 'staff')->assertSee($other->name)->assertDontSee($grace->name);
});

it('shows who deleted an item and filters what is erased within 7 days', function () {
    $admin = userWithRole(Role::Admin);
    $old = screenListing(userWithRole(Role::Lister), ListingStatus::Draft, 'Old heap');
    $new = screenListing(userWithRole(Role::Lister), ListingStatus::Draft, 'New heap');
    Livewire::actingAs($admin)->test(Listings::class)->call('trash', $old->id)->call('trash', $new->id);
    $old->forceFill(['deleted_at' => now()->subDays(25)])->saveQuietly();

    Livewire::actingAs($admin)->withQueryParams(['type' => 'listings'])->test(Trash::class)
        ->assertSee('Old heap')->assertSee('New heap')->assertSee($admin->name)
        ->set('soon', true)->assertSee('Old heap')->assertDontSee('New heap');
});

it('lists every kind together in the trash by default, and acts on mixed selections', function () {
    $admin = userWithRole(Role::Admin);
    $super = userWithRole(Role::SuperAdmin);
    $listing = screenListing(userWithRole(Role::Lister), ListingStatus::Draft, 'Tailings heap');
    $person = User::factory()->create(['name' => 'Grace Atim']);
    $person->assignRole(Role::Client->value);
    $c = Consultation::create(['name' => 'Okello', 'email' => 'o@b.c', 'service' => 'geology', 'details' => 'Licence renewal', 'source' => 'test']);
    Livewire::actingAs($admin)->test(Listings::class)->call('trash', $listing->id);
    Livewire::actingAs($admin)->test(Users::class)->call('trash', $person->id);
    $c->delete();

    $page = Livewire::actingAs($admin)->test(Trash::class)->assertSet('type', 'all')
        ->assertSee('Tailings heap')->assertSee('Grace Atim')->assertSee('Okello')
        ->assertSee('Delete forever', false); // menu text exists only for kinds the admin may delete…
    // …but not the bulk button: admins cannot delete people for good, so the All view hides it.
    expect($page->viewData('canForce'))->toBeFalse();

    // Keys are id * 10 + kind (users 1, consultations 2, listings 3).
    $page->call('selectMatching');
    expect($page->get('selected'))->toEqualCanonicalizing([$person->id * 10 + 1, $c->id * 10 + 2, $listing->id * 10 + 3]);
    $page->call('forceDeleteSelected')->assertForbidden();
    expect(User::withTrashed()->find($person->id))->not->toBeNull(); // nothing went before the refusal

    Livewire::actingAs($admin)->test(Trash::class)->set('selected', [$listing->id * 10 + 3, $c->id * 10 + 2])->call('restoreSelected');
    expect($listing->fresh()->trashed())->toBeFalse()->and($c->fresh()->trashed())->toBeFalse();

    // Quick view by key; one kind at a time still works by id.
    Livewire::actingAs($admin)->withQueryParams(['item' => $person->id * 10 + 1])->test(Trash::class)->assertSee('Person in the trash');
    Livewire::actingAs($super)->withQueryParams(['type' => 'users'])->test(Trash::class)->assertSee('Grace Atim')
        ->set('selected', [$person->id])->call('forceDeleteSelected');
    expect(User::withTrashed()->find($person->id))->toBeNull();
});

it('opens a record page for each user, listing and consultation, only for people allowed to see it', function () {
    $admin = userWithRole(Role::Admin);
    $lister = userWithRole(Role::Lister);
    $client = userWithRole(Role::Client);
    $listing = screenListing($lister, ListingStatus::Pending);
    $mine = Consultation::create(['user_id' => $client->id, 'name' => 'Amina', 'email' => 'a@b.c', 'service' => 'geology', 'details' => 'Sampling at Kilembe', 'source' => 'test']);
    $theirs = Consultation::create(['name' => 'Okello', 'email' => 'o@b.c', 'service' => 'geology', 'details' => 'Licence renewal', 'source' => 'test']);

    $this->actingAs($admin)->get("/dashboard/users/{$lister->id}")->assertOk()->assertSee($lister->email)->assertSee('Change roles');
    $this->get("/dashboard/listings/{$listing->id}")->assertOk()->assertSee($listing->title)->assertSee('Review');
    $this->get("/dashboard/consultations/{$theirs->id}")->assertOk()->assertSee('Licence renewal')->assertSee('Work on it');

    // Everyone sees their own account and records, and nothing else.
    $this->actingAs($lister)->get("/dashboard/users/{$lister->id}")->assertOk()->assertDontSee('Change roles');
    $this->get("/dashboard/users/{$client->id}")->assertForbidden();
    $this->get("/dashboard/listings/{$listing->id}")->assertOk()->assertSee('Change')->assertDontSee('Review');
    $this->actingAs($client)->get("/dashboard/listings/{$listing->id}")->assertForbidden();
    $this->get("/dashboard/consultations/{$mine->id}")->assertOk()->assertSee('Sampling at Kilembe')->assertDontSee('Work on it');
    $this->get("/dashboard/consultations/{$theirs->id}")->assertForbidden();
});

it('keeps record tabs to what the person may see and steps through the list', function () {
    $admin = userWithRole(Role::Admin);
    $lister = userWithRole(Role::Lister);
    $older = screenListing($lister, ListingStatus::Approved, 'Older lot');
    $newer = screenListing($lister, ListingStatus::Approved, 'Newer lot');
    $newer->forceFill(['updated_at' => now()->addMinute()])->saveQuietly();

    Livewire::actingAs($admin)->test(ListingRecord::class, ['listing' => $newer])
        ->assertSee('1 of 2 in the list')->assertSee(route('dashboard.listings.show', $older))
        ->set('tab', 'activity')->assertSet('tab', 'activity')
        ->set('tab', 'nonsense')->assertSet('tab', 'overview');

    // A lister has no audit tab, and no "next" beyond their own listings.
    Livewire::actingAs($lister)->test(ListingRecord::class, ['listing' => $older])
        ->set('tab', 'activity')->assertSet('tab', 'overview')
        ->set('tab', 'enquiries')->assertSet('tab', 'enquiries');
    Livewire::actingAs($lister)->test(UserRecord::class, ['user' => $lister])
        ->set('tab', 'listings')->assertSet('tab', 'overview')->assertDontSee('in the list');
});

it('works on a consultation from its page, and sends trash back to the list', function () {
    $staff = userWithRole(Role::Staff);
    $c = Consultation::create(['name' => 'Amina', 'email' => 'a@b.c', 'service' => 'geology', 'details' => 'Sampling at Kilembe', 'source' => 'test']);

    $page = Livewire::actingAs($staff)->test(ConsultationRecord::class, ['consultation' => $c])
        ->call('assignToMeHere')->assertSet('form.assigned_to', (string) $staff->id)
        ->call('advanceHere')->assertSet('form.status', 'qualified')
        ->set('form.status', 'booked')->call('save')->assertHasErrors('form.booked_for')
        ->set('form.booked_for', '2027-01-10T10:00')->call('save')->assertHasNoErrors();
    expect($c->fresh()->status->value)->toBe('booked')->and($c->fresh()->assigned_to)->toBe($staff->id);
    $page->call('trash')->assertForbidden();

    $admin = userWithRole(Role::Admin);
    Livewire::actingAs($admin)->test(ConsultationRecord::class, ['consultation' => $c])
        ->call('trash')->assertRedirect(route('dashboard.consultations'));
    expect($c->fresh()->trashed())->toBeTrue()->and(session('toast'))->toContain('moved to the trash');
});

it('exports the rows and columns chosen in the export dialog, as CSV or Excel, and audits it', function () {
    $admin = userWithRole(Role::Admin);
    $lister = userWithRole(Role::Lister);
    $a = screenListing($lister, ListingStatus::Approved, '=HYPERLINK("x") lot');
    $b = screenListing($lister, ListingStatus::Approved, 'Second lot');

    $list = Livewire::actingAs($admin)->test(Listings::class)
        ->call('openExport', ['district', 'price', 'not-a-column'])
        ->assertSet('exporting', true)->assertSet('exportRows', 'all')->assertSet('exportHidden', ['district', 'price'])
        ->assertSee('All that match (2)')->assertSee('Visible columns (7)')->assertSee('Second lot');

    $csv = $list->call('export')->effects['download'];
    $body = base64_decode($csv['content']);
    expect($csv['name'])->toStartWith('listings-')->toEndWith('.csv')
        ->and($body)->toContain("'=HYPERLINK")->toContain('Second lot')->not->toContain('Kasese')->not->toContain('Price');

    $list->call('openExport', [])->set('selected', [$b->id])->set('exportRows', 'selected')->set('exportCols', 'all')->set('exportFormat', 'xlsx');
    $xlsx = $list->call('export')->effects['download'];
    $file = tempnam(sys_get_temp_dir(), 'x');
    file_put_contents($file, base64_decode($xlsx['content']));
    $zip = new ZipArchive;
    $zip->open($file);
    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    expect($xlsx['name'])->toEndWith('.xlsx')
        ->and($sheet)->toContain('Second lot')->toContain('Kasese')->not->toContain('HYPERLINK');
    $zip->close();
    unlink($file);

    expect(AuditLog::where('action', 'export.created')->count())->toBe(2);

    // Clients cannot export; nothing is downloaded without a selection to export.
    Livewire::actingAs(userWithRole(Role::Client))->test(Consultations::class)->call('openExport', [])->assertForbidden();
    Livewire::actingAs($admin)->test(Listings::class)->set('exportRows', 'selected')->call('export')->assertStatus(422);
    Livewire::actingAs($admin)->test(Listings::class)->set('exportFormat', 'pdf')->call('export')->assertHasErrors('exportFormat');
});

it('offers the export dialog on every list an admin can export', function () {
    $admin = userWithRole(Role::Admin);
    screenListing(userWithRole(Role::Lister), ListingStatus::Approved);
    Consultation::create(['name' => 'Amina', 'email' => 'a@b.c', 'service' => 'geology', 'details' => 'Sampling at Kilembe', 'source' => 'test']);
    app(Auditor::class)->record('listing.created', null, ['title' => 'Seed']);

    foreach ([Listings::class, Users::class, Consultations::class, Invitations::class, App\Livewire\Dashboard\AuditLog::class] as $list) {
        foreach (['csv', 'xlsx'] as $format) {
            $c = Livewire::actingAs($admin)->test($list)->call('openExport', [])->assertSee('Download')
                ->set('exportFormat', $format)->set('exportCols', 'all')->call('export');
            expect($c->effects['download']['name'])->toEndWith('.'.$format);
        }
    }
});

it('sorts by several columns: shift-click adds, flips, then removes a column', function () {
    $admin = userWithRole(Role::Admin);
    $lister = userWithRole(Role::Lister);
    screenListing($lister, ListingStatus::Approved, 'Beta lot', attrs: ['price_minor' => 100]);
    screenListing($lister, ListingStatus::Approved, 'Alpha lot', attrs: ['price_minor' => 500]);
    screenListing($lister, ListingStatus::Approved, 'Gamma lot', attrs: ['price_minor' => 100]);

    $list = Livewire::actingAs($admin)->test(Listings::class)
        ->call('sortBy', 'price_minor')
        ->call('sortBy', 'title', true)->assertSet('then', 'title:asc')
        ->assertSeeInOrder(['Beta lot', 'Gamma lot', 'Alpha lot'])
        ->call('sortBy', 'title', true)->assertSet('then', 'title:desc')
        ->assertSeeInOrder(['Gamma lot', 'Beta lot', 'Alpha lot'])
        ->call('sortBy', 'title', true)->assertSet('then', '');

    // A plain click sorts by that column alone; unknown or repeated columns in the URL are dropped.
    $list->call('sortBy', 'title', true)->call('sortBy', 'updated_at')->assertSet('sort', 'updated_at')->assertSet('then', '')
        ->set('then', 'title:desc,password:asc,updated_at:asc,price_minor:asc,status:asc');
    expect($list->instance()->sortList())->toBe([['updated_at', 'asc'], ['title', 'desc'], ['price_minor', 'asc']]);
    $list->call('unsortBy', 'title')->assertSet('then', 'price_minor:asc')->call('clearSort')->assertSet('sort', '')->assertSet('then', '');
});

it('prepares big exports in the background, for the person who asked, and lets only them download it', function () {
    Notification::fake();
    Storage::fake('local');
    config(['exports.now' => 1]);
    $admin = userWithRole(Role::Admin);
    $lister = userWithRole(Role::Lister);
    screenListing($lister, ListingStatus::Approved, 'First lot');
    screenListing($lister, ListingStatus::Draft, 'Hidden draft');
    screenListing($lister, ListingStatus::Approved, 'Second lot');

    // The live tab only; the job (sync in tests) rebuilds exactly that list.
    $list = Livewire::actingAs($admin)->test(Listings::class)->set('status', 'approved')
        ->call('openExport', [])->assertSee('Prepare export')
        ->call('export')->assertNoRedirect()
        ->assertDispatched('toast', fn ($e, $p) => str_contains($p['message'], 'Preparing your export of 2 rows'));
    expect($list->effects['download'] ?? null)->toBeNull();

    $export = Export::sole();
    expect($export->status)->toBe('ready')->and($export->rows)->toBe(2)->and($export->user_id)->toBe($admin->id);
    $file = Storage::disk('local')->get($export->path);
    expect($file)->toContain('First lot')->toContain('Second lot')->not->toContain('Hidden draft');
    Notification::assertSentTo($admin, ExportReady::class);

    // My exports shows it (the bell is covered in NotificationsTest); someone else cannot download it.
    $this->actingAs($admin)->get('/dashboard/exports')->assertOk()->assertSee('Download');
    $this->actingAs(userWithRole(Role::Admin))->get(route('dashboard.exports.download', $export))->assertForbidden();
    $this->actingAs($admin)->get(route('dashboard.exports.download', $export))->assertOk()->assertDownload($export->fileName());
    expect($export->fresh()->downloaded_at)->not->toBeNull()
        ->and(AuditLog::where('action', 'export.downloaded')->count())->toBe(1);

    // Losing the permission, or the file expiring, closes the download; the prune deletes the file.
    $admin->syncRoles([Role::Client->value]);
    $this->actingAs($admin->fresh())->get(route('dashboard.exports.download', $export))->assertForbidden();
    $export->forceFill(['expires_at' => now()->subMinute()])->save();
    $this->artisan('model:prune', ['--model' => [Export::class]]);
    expect(Export::count())->toBe(0)->and(Storage::disk('local')->exists($export->path))->toBeFalse();
});

it('fails a background export if the person may no longer export the list', function () {
    Storage::fake('local');
    $client = userWithRole(Role::Client);
    $export = Export::create(['user_id' => $client->id, 'component' => Listings::class, 'name' => 'listings',
        'permission' => 'listings.export', 'format' => 'csv', 'state' => ['status' => 'all']]);

    expect(fn () => (new RunExport($export))->handle())->toThrow(RuntimeException::class);
    expect(auth()->user())->toBeNull();

    $export->update(['component' => User::class]);
    expect(fn () => (new RunExport($export))->handle())->toThrow(RuntimeException::class, 'Not a list');
});
