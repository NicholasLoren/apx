<?php

use App\Enums\ProfileStatus;
use App\Enums\Role;
use App\Livewire\Dashboard\ProfileForm;
use App\Livewire\Dashboard\ProfileReview;
use App\Livewire\Experts\Browse;
use App\Livewire\Experts\Contact;
use App\Models\District;
use App\Models\Inquiry;
use App\Models\Mineral;
use App\Models\Profile;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Notifications\CompanyInvitation;
use App\Notifications\InquiryReceived;
use App\Notifications\ProfileDecided;
use App\Notifications\ServiceOrderUpdated;
use App\Support\Marketplace\Inquiries;
use App\Support\Network\Profiles;
use App\Support\PersonalData;
use Database\Seeders\ListOptionsSeeder;
use Database\Seeders\MineralsSeeder;
use Database\Seeders\TaxonomySeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function profiles(): Profiles
{
    return app(Profiles::class);
}

/** A complete, live professional profile in Kasese, copper, exploration geology. */
function liveProfile(?User $owner = null, array $attrs = [], string $kind = 'individual'): Profile
{
    app(TaxonomySeeder::class)->run();
    app(MineralsSeeder::class)->run();
    app(ListOptionsSeeder::class)->run();
    $owner ??= userWithRole($kind === 'company' ? Role::Company : Role::Professional);
    $profile = profiles()->create($owner, $kind);
    $profile->forceFill($attrs + [
        'name' => $kind === 'company' ? 'Rwenzori Geoscience Ltd' : 'Grace Atim', 'title' => 'Exploration geologist', 'headline' => 'Copper and cobalt exploration in the Rwenzori belt',
        'bio' => str_repeat('Twelve years mapping and sampling copper and cobalt prospects in western Uganda. ', 3),
        'disciplines' => ['geologist'], 'years_experience' => 12, 'status' => ProfileStatus::Published, 'published_at' => now(),
    ])->save();
    $profile->districts()->sync([District::firstOrCreate(['slug' => 'kasese'], ['name' => 'Kasese'])->id]);
    $profile->minerals()->sync(Mineral::where('slug', 'copper')->pluck('id'));

    return $profile->fresh();
}

test('a professional creates, fills in and submits a profile; staff approve it and the owner is told', function () {
    Notification::fake();
    app(ListOptionsSeeder::class)->run();
    $pro = userWithRole(Role::Professional);
    $staff = userWithRole(Role::Staff);
    $kasese = District::firstOrCreate(['slug' => 'kasese'], ['name' => 'Kasese']);

    $form = Livewire::actingAs($pro)->test(ProfileForm::class)->call('create', 'individual')->assertSet('kind', 'individual');
    $form->call('submit')->assertHasErrors('profile'); // still missing things

    $form->set('title', 'Exploration geologist')->set('headline', 'Copper and cobalt exploration in the Rwenzori belt')
        ->set('bio', str_repeat('Twelve years mapping and sampling copper prospects. ', 4))
        ->set('disciplines', ['geologist'])->set('yearsExperience', '12')->set('addDistrict', (string) $kasese->id)
        ->set('links', "https://example.org/paper\nnot a link")->call('save')->assertHasErrors('links')
        ->set('links', 'https://example.org/paper')->call('submit')->assertHasNoErrors();

    $profile = $pro->profiles()->sole();
    expect($profile->status)->toBe(ProfileStatus::Pending)->and($profile->links)->toBe(['https://example.org/paper']);
    auth()->forgetGuards(); // as a guest
    $this->get(route('experts.show', $profile))->assertNotFound();
    $this->actingAs($pro)->get(route('experts.show', $profile))->assertOk()->assertSee('Preview');

    expect(fn () => profiles()->approve($pro, $profile))->toThrow(AuthorizationException::class);
    Livewire::actingAs($staff)->test(ProfileReview::class)->assertSee($profile->name)
        ->call('select', $profile->id)->call('approve')->assertHasNoErrors();

    expect($profile->fresh()->status)->toBe(ProfileStatus::Published);
    Notification::assertSentTo($pro, ProfileDecided::class);
    auth()->forgetGuards();
    $this->get(route('experts.show', $profile))->assertOk()->assertSee($pro->name)->assertSee('Contact or hire');
});

test('only those with the profiles grant can create one, and each kind only once', function () {
    $client = userWithRole(Role::Client);
    expect(fn () => profiles()->create($client, 'individual'))->toThrow(AuthorizationException::class);

    $pro = userWithRole(Role::Professional);
    profiles()->create($pro, 'individual');
    expect(fn () => profiles()->create($pro, 'individual'))->toThrow(ValidationException::class);

    $other = liveProfile();
    expect(fn () => profiles()->save($pro, $other, ['name' => 'Hijack'], [], []))->toThrow(AuthorizationException::class);
});

test('editing a live profile keeps it live and puts it in the review queue', function () {
    $profile = liveProfile();
    $staff = userWithRole(Role::Staff);

    profiles()->save($profile->owner, $profile, ['headline' => 'Now also doing tailings studies across Kasese'], [], [$profile->districts->first()->id]);
    expect($profile->fresh()->status)->toBe(ProfileStatus::Published)->and($profile->fresh()->changed_at)->not->toBeNull();

    Livewire::actingAs($staff)->test(ProfileReview::class)->set('show', 'changed')->assertSee($profile->name)
        ->call('select', $profile->id)->call('reviewed');
    expect($profile->fresh()->changed_at)->toBeNull();

    Livewire::actingAs($staff)->test(ProfileReview::class)->call('select', $profile->id)->call('takeDown')->assertHasErrors('reason')
        ->set('reason', 'Claims a licence we could not find in the register.')->call('takeDown')->assertHasNoErrors();
    expect($profile->fresh()->status)->toBe(ProfileStatus::TakenDown);
    auth()->forgetGuards();
    $this->get(route('experts.show', $profile))->assertNotFound();
});

test('the experts index lists live profiles with filters in the URL', function () {
    $geo = liveProfile();
    $lawyer = liveProfile(attrs: ['name' => 'Daniel Ssempijja', 'title' => 'Mining lawyer', 'disciplines' => ['mining-lawyer'], 'years_experience' => 4, 'availability' => 'unavailable']);
    $draft = liveProfile(attrs: ['name' => 'Hidden Draft', 'status' => ProfileStatus::Draft]);

    $this->get(route('experts'))->assertOk()->assertSee('Grace Atim')->assertSee('Daniel Ssempijja')->assertDontSee('Hidden Draft')->assertDontSee('Sample profiles');

    Livewire::test(Browse::class)->set('experience', '10')->assertSee('Grace Atim')->assertDontSee('Daniel Ssempijja');
    Livewire::test(Browse::class)->set('available', true)->assertSee('Grace Atim')->assertDontSee('Daniel Ssempijja');
    Livewire::test(Browse::class)->set('mineral', 'copper')->assertSee('Grace Atim');
    Livewire::test(Browse::class)->set('kind', 'company')->assertSee('No experts match');
    Livewire::withQueryParams(['category' => 'mining-lawyer'])->test(Browse::class)->assertSee('Daniel Ssempijja')->assertDontSee('Grace Atim');
});

test('the experts page, home and districts show samples until the first profile is live', function () {
    $this->get(route('experts'))->assertOk()->assertSee('Sample profiles');
    $profile = liveProfile();
    $this->get(route('experts'))->assertDontSee('Sample profiles');
    $this->get(route('home'))->assertSee(route('experts.show', $profile));
    $this->get(route('districts.show', 'kasese'))->assertSee(route('experts.show', $profile));
});

test('a signed-in client asks a question, or hires, which opens a service order for the expert', function () {
    Notification::fake();
    $profile = liveProfile();
    $client = userWithRole(Role::Client);

    Livewire::actingAs($client)->test(Contact::class, ['profile' => $profile])
        ->set('body', 'Do you also review resource estimates for tin licences?')
        ->call('send')->assertHasNoErrors()->assertSet('sent', fn ($s) => str_contains($s, 'Sent.'));
    expect(Inquiry::sole()->verified_at)->not->toBeNull();
    Notification::assertSentTo($profile->owner, InquiryReceived::class);

    Livewire::actingAs($client)->test(Contact::class, ['profile' => $profile, 'intent' => 'hire'])
        ->assertSet('intent', 'hire')
        ->set('title', 'Mapping near Kilembe')
        ->set('body', 'A two-week mapping programme near Kilembe in March, budget about $9,000.')
        ->call('send')->assertHasNoErrors()->assertRedirect();

    $order = ServiceOrder::sole();
    expect($order->type)->toBe('expert-hire')->and($order->assignee_id)->toBe($profile->user_id)->and($order->client_id)->toBe($client->id);
    Notification::assertSentTo($profile->owner, ServiceOrderUpdated::class, fn ($n) => $n->toArray($profile->owner)['title'] === "{$client->name} wants to hire you");

    // Guests are asked to sign in to hire.
    auth()->forgetGuards();
    Livewire::test(Contact::class, ['profile' => $profile, 'intent' => 'hire'])->assertSee('Sign in to hire');

    // No hire path while they are not taking work.
    $profile->update(['availability' => 'unavailable']);
    Livewire::actingAs($client)->test(Contact::class, ['profile' => $profile->fresh(), 'intent' => 'hire'])->assertSet('intent', 'enquiry')->assertDontSee('Ask a question');

    Livewire::actingAs($profile->owner)->test(ProfileForm::class, ['kind' => 'individual'])->set('tab', 'enquiries')->assertSee('tin licences');
});

test('a guest confirms their email before the enquiry reaches the expert', function () {
    Notification::fake();
    $profile = liveProfile();

    Livewire::test(Contact::class, ['profile' => $profile])
        ->set('name', 'Amina K')->set('email', 'amina@example.org')->set('body', 'Do you review resource estimates for tin?')
        ->call('send')->assertHasNoErrors();
    Notification::assertNotSentTo($profile->owner, InquiryReceived::class);

    $inquiry = Inquiry::sole();
    $this->get(URL::temporarySignedRoute('inquiries.confirm', now()->addDay(), ['inquiry' => $inquiry->id]))
        ->assertRedirect(route('experts.show', $profile));
    Notification::assertSentTo($profile->owner, InquiryReceived::class);
});

test('a company invites a professional, who appears on the company profile once they accept', function () {
    Notification::fake();
    $company = liveProfile(kind: 'company', attrs: ['name' => 'Rwenzori Geoscience Ltd', 'years_experience' => 9]);
    $person = liveProfile();

    expect(fn () => profiles()->invite($company->owner, $company, 'nobody@example.org', null))->toThrow(ValidationException::class);
    Livewire::actingAs($company->owner)->test(ProfileForm::class, ['kind' => 'company'])->set('tab', 'team')
        ->set('memberEmail', $person->owner->email)->set('memberRole', 'Principal geologist')->call('invite')->assertHasNoErrors();
    Notification::assertSentTo($person->owner, CompanyInvitation::class);

    $this->get(route('experts.show', $company))->assertDontSee('Grace Atim');
    Livewire::actingAs($person->owner)->test(ProfileForm::class, ['kind' => 'individual'])->set('tab', 'team')
        ->assertSee('Rwenzori Geoscience Ltd')->call('respond', $company->id, true);

    $this->get(route('experts.show', $company))->assertSee('Grace Atim')->assertSee('People');
    $this->get(route('experts.show', $person))->assertSee('Works with')->assertSee('Principal geologist');
});

test('company logos are re-encoded and work files are public PDFs', function () {
    Storage::fake('public');
    $company = liveProfile(kind: 'company', attrs: ['name' => 'Rwenzori Geoscience Ltd']);

    Livewire::actingAs($company->owner)->test(ProfileForm::class, ['kind' => 'company'])
        ->set('logo', UploadedFile::fake()->image('logo.png', 300, 300))->assertHasNoErrors()
        ->set('work', UploadedFile::fake()->createWithContent('capability.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF"))->assertHasNoErrors();

    $company->refresh();
    expect($company->getFirstMedia('logo')->mime_type)->toBe('image/webp')
        ->and($company->getMedia('work'))->toHaveCount(1)
        ->and($company->changed_at)->not->toBeNull(); // a live profile's new file goes to review
});

test('erasing an account removes its profiles and the enquiries they received', function () {
    $profile = liveProfile();
    $owner = $profile->owner;
    app(Inquiries::class)->create($profile, ['name' => 'X Y', 'email' => 'xy@example.org', 'phone' => null, 'body' => 'A question about tin reviews here.'], null);

    expect(app(PersonalData::class)->export($owner)['profiles'][0]['enquiries_received'])->toHaveCount(1);
    app(PersonalData::class)->erase($owner);

    expect(Profile::withTrashed()->count())->toBe(0)->and(Inquiry::withTrashed()->count())->toBe(0);
});

test('profile menu and review queue show to the right people', function () {
    $pro = userWithRole(Role::Professional);
    $client = userWithRole(Role::Client);
    $staff = userWithRole(Role::Staff);

    $this->actingAs($pro)->get(route('dashboard.profile'))->assertOk()->assertSee('Create the profile');
    $this->actingAs($client)->get(route('dashboard.profile'))->assertOk()->assertSee('Profiles are for professionals and companies');
    $this->actingAs($client)->get(route('dashboard.profile-review'))->assertForbidden();
    $this->actingAs($staff)->get(route('dashboard.profile-review'))->assertOk();
});

test('a draft profile\'s address follows its name until it has been public', function () {
    $co = userWithRole(Role::Company);
    $profile = profiles()->create($co, 'company');
    profiles()->save($co, $profile, ['name' => 'Rwenzori Geoscience Ltd'], [], []);
    expect($profile->fresh()->slug)->toBe('rwenzori-geoscience-ltd');

    $live = liveProfile();
    $slug = $live->slug;
    profiles()->save($live->owner, $live, ['name' => 'Grace Atim-Okello'], [], []);
    expect($live->fresh()->slug)->toBe($slug);
});
