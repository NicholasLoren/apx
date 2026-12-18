<?php

use App\Enums\ListingStatus;
use App\Enums\Role;
use App\Livewire\Dashboard\ListingForm;
use App\Livewire\Dashboard\Moderation;
use App\Livewire\Marketplace\Browse;
use App\Livewire\Marketplace\Enquire;
use App\Models\District;
use App\Models\Inquiry;
use App\Models\Listing;
use App\Models\ListingType;
use App\Models\Mineral;
use App\Models\User;
use App\Notifications\ConfirmInquiry;
use App\Notifications\InquiryReceived;
use App\Notifications\ListingDecided;
use App\Support\GlbFile;
use App\Support\PersonalData;
use Database\Seeders\MineralsSeeder;
use Database\Seeders\TaxonomySeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Js;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');
    seedRoles();
    app(TaxonomySeeder::class)->run();
    app(MineralsSeeder::class)->run();
    District::forceCreate(['name' => 'Kasese', 'slug' => 'kasese']);
});

function fakePdf(string $name): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
}

function listingFor(User $owner, ListingStatus $status = ListingStatus::Approved, array $attrs = []): Listing
{
    $listing = Listing::create($attrs + [
        'owner_id' => $owner->id,
        'listing_type_id' => ListingType::where('slug', 'ore')->value('id'),
        'district_id' => District::value('id'),
        'title' => 'Copper sulphide ore, 40 t lot',
        'body' => str_repeat('Chalcopyrite ore stockpiled at the portal, sampled in March. ', 3),
        'price_minor' => 290000, 'currency' => 'USD', 'price_unit' => 't',
    ]);
    $listing->syncIntents(['sale']);
    $listing->minerals()->sync(Mineral::where('slug', 'copper')->pluck('id'));
    $listing->forceFill(['status' => $status, 'published_at' => $status === ListingStatus::Approved ? now() : null, 'submitted_at' => now()])->save();

    return $listing;
}

it('lets a lister save a draft and submit it once the checklist is complete', function () {
    $lister = userWithRole(Role::Lister);

    $form = Livewire::actingAs($lister)->test(ListingForm::class)
        ->set('type', 'ore')->set('title', 'Cassiterite tailings, 120 t')
        ->set('body', str_repeat('Tailings from the old Mwerasandu workings, sampled by a geologist. ', 2))
        ->set('intents', ['sale', 'joint_venture'])->set('minerals', ['tin'])->set('district', 'kasese')
        ->set('specs', ['grade' => '0.35% Sn', 'tonnage' => '120', 'licence' => 'ignored'])
        ->set('priceMode', 'offers')->set('unit', 't')
        ->set('paymentMethods', ['bank-transfer'])->set('fulfilment', ['collection'])
        ->call('save')->assertHasNoErrors()->assertSee('Draft saved');

    $listing = Listing::sole();
    expect($listing->status)->toBe(ListingStatus::Draft)
        ->and($listing->specs)->toBe(['grade' => '0.35% Sn', 'tonnage' => '120'])
        ->and($listing->priceLabel())->toBe('Offers')
        ->and(array_map(fn ($i) => $i->value, $listing->intents()))->toEqualCanonicalizing(['sale', 'joint_venture']);

    $form->call('submit')->assertHasErrors('listing'); // no photo yet
    expect($listing->fresh()->status)->toBe(ListingStatus::Draft);

    $form->set('photos', [UploadedFile::fake()->image('pile.jpg', 800, 600)])->call('submit')->assertHasNoErrors()->assertRedirect('/dashboard/listings');
    expect($listing->fresh()->status)->toBe(ListingStatus::Pending)
        ->and($listing->fresh()->getMedia('images'))->toHaveCount(1);

    auth()->logout();
    $this->get('/marketplace/'.$listing->slug)->assertNotFound(); // not public until approved
    $this->actingAs($lister)->get('/marketplace/'.$listing->slug)->assertOk()->assertSee('Preview: not public');
});

it('saves a bare draft with only a title', function () {
    Livewire::actingAs(userWithRole(Role::Lister))->test(ListingForm::class)
        ->set('title', 'Wolframite concentrate, 8 t')->set('priceMode', 'offers')
        ->call('save')->assertHasNoErrors()->assertSee('Before you submit, add:');

    expect(Listing::sole())->specs->toBe([])->intents()->toBe([]);
});

it('rejects small photos and keeps clients out of the listing form', function () {
    $lister = userWithRole(Role::Lister);
    Livewire::actingAs($lister)->test(ListingForm::class)
        ->set('title', 'Wolframite concentrate, 8 t')->set('photos', [UploadedFile::fake()->image('tiny.jpg', 200, 150)])
        ->call('save')->assertHasErrors('photos.0');

    $this->actingAs(userWithRole(Role::Client))->get('/dashboard/listings/new')->assertForbidden();
});

it('lets only the owner edit a listing, and only while it is a draft or rejected', function () {
    $owner = userWithRole(Role::Lister);
    $listing = listingFor($owner);

    $this->actingAs(userWithRole(Role::Lister))->get("/dashboard/listings/{$listing->id}/edit")->assertForbidden();
    $this->get("/dashboard/listings/{$listing->id}")->assertForbidden();

    $form = Livewire::actingAs($owner)->test(ListingForm::class, ['listing' => $listing])->assertSee('Back to draft and edit');
    $form->set('title', 'Changed while live, should not save')->call('save')->assertForbidden();

    $form = Livewire::actingAs($owner)->test(ListingForm::class, ['listing' => $listing])->call('withdraw');
    expect($listing->fresh()->status)->toBe(ListingStatus::Draft)->and($listing->fresh()->isPublic())->toBeFalse();
    auth()->logout();
    $this->get('/marketplace/'.$listing->slug)->assertNotFound();
});

it('lets moderators approve, send back with a reason, and take down', function () {
    Notification::fake();
    $owner = userWithRole(Role::Lister);
    $staff = userWithRole(Role::Staff);
    $a = listingFor($owner, ListingStatus::Pending);
    $b = listingFor($owner, ListingStatus::Pending, ['title' => 'Gold tailings, 300 t']);

    $this->actingAs($owner)->get('/dashboard/moderation')->assertForbidden();
    $this->actingAs($staff)->get('/dashboard/moderation')->assertOk()->assertSee($a->title);

    Livewire::actingAs($staff)->test(Moderation::class)->call('approve', $a->id)->assertHasNoErrors();
    expect($a->fresh()->status)->toBe(ListingStatus::Approved)->and($a->fresh()->moderated_by)->toBe($staff->id);
    Notification::assertSentTo($owner, ListingDecided::class);
    auth()->logout();
    $this->get('/marketplace/'.$a->slug)->assertOk()->assertSee('Contact the seller');

    $m = Livewire::actingAs($staff)->test(Moderation::class)->set('viewing', $b->id)->call('decide', 'reject')
        ->set('reason', 'short')->call('confirm')->assertHasErrors('reason');
    $m->set('reason', 'Add a photo of the material and the assay date.')->call('confirm')->assertHasNoErrors();
    expect($b->fresh()->status)->toBe(ListingStatus::Rejected)->and($b->fresh()->rejection_reason)->toContain('assay date');
    expect($b->fresh()->status->editable())->toBeTrue();

    Livewire::actingAs($staff)->test(Moderation::class)->set('viewing', $a->id)->call('decide', 'takedown')
        ->set('reason', 'The licence number is not on the DGSM register.')->call('confirm');
    expect($a->fresh()->status)->toBe(ListingStatus::TakenDown);
    auth()->logout();
    $this->get('/marketplace/'.$a->slug)->assertNotFound();

    $this->assertDatabaseHas('audit_logs', ['action' => 'listing.taken_down', 'subject_id' => $a->id, 'actor_id' => $staff->id]);
});

it('does not let a moderator decide on their own listing', function () {
    $staff = userWithRole(Role::Staff);
    $staff->assignRole(Role::Lister->value);
    $own = listingFor($staff, ListingStatus::Pending);

    Livewire::actingAs($staff)->test(Moderation::class)->call('approve', $own->id)->assertForbidden();
    expect($own->fresh()->status)->toBe(ListingStatus::Pending);
});

it('filters the public marketplace and shows samples before the first listing', function () {
    $this->get('/marketplace')->assertOk()->assertSee('Sample listings');

    $owner = userWithRole(Role::Lister);
    $ore = listingFor($owner);
    listingFor($owner, ListingStatus::Pending, ['title' => 'Hidden pending listing']);
    $lease = listingFor($owner, attrs: ['title' => 'Excavator for lease', 'listing_type_id' => ListingType::where('slug', 'equipment')->value('id')]);
    $lease->syncIntents(['lease']);

    $this->get('/marketplace')->assertOk()->assertDontSee('Sample listings')->assertSee($ore->title)->assertDontSee('Hidden pending listing');

    Livewire::test(Browse::class)->set('intent', 'lease')->assertSee('Excavator for lease')->assertDontSee($ore->title);
    Livewire::test(Browse::class)->set('mineral', 'copper')->set('q', 'sulphide')->assertSee($ore->title)->assertDontSee('Excavator');
    Livewire::test(Browse::class)->set('has', 'report')->assertSee('Nothing matches');
    // Last: query params stick to later Livewire::test calls in the same test.
    Livewire::withQueryParams(['type' => 'equipment'])->test(Browse::class)->assertSee('Excavator for lease')->assertDontSee($ore->title);
});

it('asks guests to confirm an enquiry before the seller sees it', function () {
    Notification::fake();
    $owner = userWithRole(Role::Lister);
    $listing = listingFor($owner);

    Livewire::test(Enquire::class, ['listing' => $listing])
        ->set('name', 'Amina Buyer')->set('email', 'amina@example.com')
        ->set('body', 'Can I inspect the stockpile next week? We need 40 t.')
        ->call('send')->assertHasNoErrors()->assertSee('we emailed amina@example.com');

    $inquiry = Inquiry::sole();
    expect($inquiry->verified_at)->toBeNull();
    Notification::assertSentOnDemand(ConfirmInquiry::class);
    Notification::assertNotSentTo($owner, InquiryReceived::class);

    $this->get(URL::temporarySignedRoute('inquiries.confirm', now()->addDay(), ['inquiry' => $inquiry->id]))
        ->assertRedirect('/marketplace/'.$listing->slug);
    expect($inquiry->fresh()->verified_at)->not->toBeNull();
    Notification::assertSentTo($owner, InquiryReceived::class);

    $this->get(route('inquiries.confirm', $inquiry))->assertForbidden(); // unsigned
});

it('sends a signed-in buyer enquiry straight to the seller, and drops honeypot spam', function () {
    Notification::fake();
    $owner = userWithRole(Role::Lister);
    $listing = listingFor($owner);

    Livewire::actingAs(userWithRole(Role::Client))->test(Enquire::class, ['listing' => $listing])
        ->set('body', 'Is the price negotiable for the full lot of 40 t?')->call('send')->assertSee('The seller has your message');
    Notification::assertSentTo($owner, InquiryReceived::class);

    auth()->logout();
    Livewire::test(Enquire::class, ['listing' => $listing])
        ->set('name', 'Bot')->set('email', 'bot@example.com')->set('website', 'http://spam.example')
        ->set('body', 'Buy cheap things at our website today!')->call('send');
    expect(Inquiry::count())->toBe(1);
});

it('guards reports: private disk, sensitive ones behind sign-in and terms', function () {
    $owner = userWithRole(Role::Lister);
    $listing = listingFor($owner);
    $open = $listing->addMedia(fakePdf('assay.pdf'))->toMediaCollection('documents');
    $secret = $listing->addMedia(fakePdf('survey.pdf'))
        ->withCustomProperties(['sensitive' => true])->toMediaCollection('documents');

    expect($open->disk)->toBe('local');
    $this->get(route('listings.document', [$listing->slug, $open->uuid]))->assertOk()->assertDownload('assay.pdf');
    $this->get(route('listings.document', [$listing->slug, $secret->uuid]))->assertRedirect('/login');

    $buyer = userWithRole(Role::Client);
    $this->actingAs($buyer)->get(route('listings.document', [$listing->slug, $secret->uuid]))->assertOk()->assertSee('Before you download');
    $this->actingAs($buyer)->post(route('listings.document', [$listing->slug, $secret->uuid]), ['accept' => 1])->assertDownload('survey.pdf');
    $this->assertDatabaseHas('audit_logs', ['action' => 'listing.document_downloaded', 'actor_id' => $buyer->id]);

    $listing->forceFill(['status' => ListingStatus::Draft])->save();
    $this->actingAs($buyer)->get(route('listings.document', [$listing->slug, $open->uuid]))->assertNotFound();
    $this->actingAs($owner)->get(route('listings.document', [$listing->slug, $secret->uuid]))->assertDownload();
});

it('erases a person\'s listings and their files with the account', function () {
    $owner = userWithRole(Role::Lister);
    $listing = listingFor($owner);
    $media = $listing->addMedia(UploadedFile::fake()->image('a.webp', 800, 600))->toMediaCollection('images');
    Storage::disk('public')->assertExists($media->getPathRelativeToRoot());

    expect(app(PersonalData::class)->export($owner)['listings'])->toHaveCount(1);
    app(PersonalData::class)->erase($owner);

    expect(Listing::withTrashed()->count())->toBe(0);
    Storage::disk('public')->assertMissing($media->getPathRelativeToRoot());
});

it('counts waiting listings in the menu for moderators', function () {
    listingFor(userWithRole(Role::Lister), ListingStatus::Pending);
    $this->actingAs(userWithRole(Role::Staff))->get('/dashboard/moderation')->assertOk()
        ->assertSeeInOrder(['Listing moderation', '1']);
});

it('stores every uploaded photo as an optimised WebP with relative URLs, and adds editor batches to the unsaved photos', function () {
    $lister = userWithRole(Role::Lister);
    $form = Livewire::actingAs($lister)->test(ListingForm::class)
        ->set('title', 'Wolframite concentrate, 8 t')->set('priceMode', 'offers')
        ->set('incoming', [UploadedFile::fake()->image('first.jpg', 3600, 2400)])
        ->set('incoming', [UploadedFile::fake()->image('second.png', 900, 700), UploadedFile::fake()->image('third.webp', 800, 600)])
        ->assertCount('photos', 3)->assertSet('incoming', [])
        ->call('removePending', 2)->assertCount('photos', 2)
        ->set('incoming', [UploadedFile::fake()->image('tiny.jpg', 300, 200)])->assertHasErrors('photos.2')
        ->call('removePending', 2)
        ->call('save')->assertHasNoErrors();

    $media = Listing::sole()->getMedia('images');
    expect($media)->toHaveCount(2)
        ->and($media->pluck('mime_type')->unique()->all())->toBe(['image/webp'])
        ->and($media[0]->file_name)->toEndWith('.webp')
        ->and($media[0]->name)->toBe('first')
        ->and(array_slice(getimagesize($media[0]->getPath()), 0, 2))->toBe([2400, 1600])
        ->and(file_exists($media[0]->getPath('card')))->toBeTrue()
        ->and($media[0]->getUrl('card'))->toStartWith('/storage/')
        ->and($media[0]->getFullUrl('card'))->toStartWith('http');
});

it('accepts only self-contained glTF 2.0 models the viewer can open', function (string $bytes, ?string $problem) {
    $path = tempnam(sys_get_temp_dir(), 'glb');
    file_put_contents($path, $bytes);
    $found = GlbFile::problem($path);
    unlink($path);

    $problem === null ? expect($found)->toBeNull() : expect($found)->toContain($problem);
})->with([
    'a sample crystal' => fn () => [GlbFile::sample(), null],
    'a text file' => fn () => ['solid cube facet normal 0 0 1 endsolid', 'not a 3D model'],
    'glTF 1' => fn () => [substr_replace(GlbFile::sample(), pack('V', 1), 4, 4), 'glTF 1'],
    'cut short' => fn () => [substr(GlbFile::sample(), 0, -40), 'damaged or incomplete'],
    'outside files' => fn () => [GlbFile::sample(['buffers' => [['uri' => 'https://example.com/data.bin']]]), 'separate files'],
    'Draco' => fn () => [GlbFile::sample(['extensionsRequired' => ['KHR_draco_mesh_compression']]), 'Draco'],
    'unknown extension' => fn () => [GlbFile::sample(['extensionsRequired' => ['VENDOR_magic']]), 'VENDOR_magic'],
    'no shapes' => fn () => [GlbFile::sample(['meshes' => []]), 'no 3D shapes'],
]);

it('saves a 3D model with the listing and shows it on the listing pages', function () {
    $lister = userWithRole(Role::Lister);
    $form = Livewire::actingAs($lister)->test(ListingForm::class)
        ->set('title', 'Amethyst geode, 40 kg')->set('priceMode', 'offers')
        ->set('model3d', UploadedFile::fake()->createWithContent('geode.glb', 'not really a model'))->assertHasErrors('model3d')
        ->set('model3d', UploadedFile::fake()->createWithContent('geode.obj', GlbFile::sample()))->assertHasErrors(['model3d' => 'extensions'])
        ->set('model3d', UploadedFile::fake()->createWithContent('geode.glb', GlbFile::sample()))->assertHasNoErrors()
        ->call('save')->assertHasNoErrors();

    $listing = Listing::sole();
    $model = $listing->getFirstMedia('model');
    expect($model)->not->toBeNull()->and($model->file_name)->toEndWith('.glb')->and($model->name)->toBe('geode');

    $this->actingAs($lister)->get(route('dashboard.listings.show', $listing))->assertOk()->assertSee('3D model')->assertSee('View in 3D')->assertSee(Js::from($model->getUrl()), false);
    $this->get('/marketplace/'.$listing->slug)->assertOk()->assertSee('View in 3D');

    // Removing it, while the listing is a draft.
    $form->call('removeMedia', $model->id);
    expect($listing->fresh()->getFirstMedia('model'))->toBeNull();
});
