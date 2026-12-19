<?php

use App\Enums\Role;
use App\Livewire\Dashboard\Pages;
use App\Livewire\Dashboard\Trash;
use App\Models\AuditLog;
use App\Models\Page;
use App\Support\Content\Markdown;
use App\Support\Settings\Settings;
use Livewire\Livewire;

it('serves About, the standards and the legal notices from the CMS (FR-04, FR-122)', function () {
    $this->get('/about')->assertOk()->assertSee('We never invent numbers');
    $this->get('/standards')->assertOk()->assertSee('OECD Due Diligence Guidance')->assertSee('ICGLR')->assertSee('CRAFT')->assertSee('planetGOLD')->assertSee('Mining and Minerals Act, 2022');
    $this->get('/terms')->assertOk()->assertSee('Draft for legal review')->assertSee('governed by the laws of Uganda');
    $this->get('/cookies')->assertOk()->assertSee('Change cookie settings')->assertSee(config('session.cookie'));
    $this->get('/')->assertSee(route('standards'))->assertSee(route('help.index'));
});

it('has a Help Center covering listing, consultations, KYC and payments (FR-03)', function () {
    expect(Page::where('kind', 'help')->count())->toBeGreaterThanOrEqual(8)
        ->and(Page::where('kind', 'help')->pluck('section')->unique()->all())->toContain('listing', 'consultations', 'kyc', 'payments');

    $this->get('/help')->assertOk()->assertSeeInOrder(['Accounts and getting started', 'Orders on the exchange', 'Listing and selling', 'Consultations and services'])
        ->assertSee('Book a consultation')->assertDontSee('Identity checks for sellers'); // KYC waits for its module
    $this->get('/help/list-for-sale')->assertOk()->assertSee('Submit for review')->assertSee('Why a listing is sent back');
    $this->get('/help/identity-checks')->assertNotFound();
    $this->get('/help/about')->assertNotFound(); // site pages are not Help articles
});

it('renders Markdown safely, with live values and heading anchors', function () {
    config(['privacy.consultations_months' => 18]);

    $html = Markdown::render("## Your rights\n\nKept {privacy.consultations_months} months. <script>alert(1)</script> [x](javascript:alert(1)) {unknown.value}\n\n| A | B |\n|---|---|\n| 1 | 2 |");

    expect($html)->toContain('<h2 id="your-rights">')->toContain('Kept 18 months')
        ->toContain('&lt;script&gt;')->not->toContain('<script>')->not->toContain('javascript:')
        ->toContain('{unknown.value}')->toContain('<div class="apx-table-scroll"><table>');
});

it('lays out {cards}, {steps} and {checks} lists, skipping unknown icons', function () {
    $html = Markdown::render("{cards}\n\n- :clock: **Time saved**: One person chases.\n- :no-such-icon: **Plain** Text\n\n{steps}\n\n1. **First**: Do this.\n\n{checks}\n\n- Budget <b>x</b>\n\n- Loose item");

    expect($html)->toContain('<ul class="apx-cards"><li><span class="apx-card-icon"><svg')
        ->toContain('<h3>Time saved</h3><p>One person chases.</p>')
        ->toContain('<li><div><h3>Plain</h3><p>Text</p></div></li>')
        ->toContain('<ol class="apx-steps"><li><div><h3>First</h3><p>Do this.</p>')
        ->toContain('<ul class="apx-checks"><li><svg')->toContain('Budget &lt;b&gt;x&lt;/b&gt;')->toContain('Loose item')
        ->not->toContain('{cards}')->not->toContain('<b>');
});

it('serves the project management and expert sourcing text from the CMS (FR-90, FR-100)', function () {
    $page = Page::where('slug', 'project-management')->firstOrFail();
    expect($page->url())->toBe(route('services.show', 'project-management'))
        ->and(Page::where('slug', 'expert-sourcing')->value('kind'))->toBe('page');

    $this->get('/services/project-management')->assertOk()->assertSee('class="apx-cards"', false)->assertSee('apx-checks', false);

    $page->update(['body' => "## Built for you\n\nNew text."]);
    $this->get('/services/project-management')->assertOk()->assertSee('Built for you')->assertDontSee('Industrial expertise');

    $page->update(['published_at' => null]);
    $this->get('/services/project-management')->assertNotFound();

    Livewire::actingAs(userWithRole(Role::Admin))->withQueryParams(['slug' => 'project-management'])->test(Pages::class)
        ->call('unpublish')->assertForbidden();
});

it('keeps edits to a live page as a draft until someone publishes them (FR-122)', function () {
    $staff = userWithRole(Role::Staff);
    $admin = userWithRole(Role::Admin);

    Livewire::actingAs($staff)->withQueryParams(['page' => 'terms'])->test(Pages::class)
        ->assertSet('form.title', 'Terms of use')
        ->set('form.body', "## Law\n\nThese terms are governed by the laws of the Republic of Uganda.")
        ->set('tab', 'preview')->assertSee('the Republic of Uganda')
        ->call('save')->assertHasNoErrors()
        ->assertDontSee('wire:click="publish"', false); // staff cannot publish

    $terms = Page::where('slug', 'terms')->first();
    expect($terms->hasDraft())->toBeTrue();
    $this->get('/terms')->assertDontSee('the Republic of Uganda');

    Livewire::actingAs($staff)->withQueryParams(['page' => 'terms'])->test(Pages::class)->call('publish')->assertForbidden();

    Livewire::actingAs($admin)->withQueryParams(['page' => 'terms'])->test(Pages::class)
        ->assertSet('form.body', "## Law\n\nThese terms are governed by the laws of the Republic of Uganda.")
        ->set('form.under_review', false)
        ->call('publish')->assertHasNoErrors();

    expect($terms->refresh())->hasDraft()->toBeFalse()->under_review->toBeFalse()->published_at->isToday()->toBeTrue();
    $this->get('/terms')->assertSee('the Republic of Uganda')->assertDontSee('Draft for legal review');
    expect(AuditLog::where('action', 'page.published')->first()->meta['changed'])->toBe(['body', 'under_review']);
});

it('discards a draft, and clears it when it matches what is live', function () {
    $admin = userWithRole(Role::Admin);
    $about = Page::where('slug', 'about')->first();

    $page = Livewire::actingAs($admin)->withQueryParams(['page' => 'about'])->test(Pages::class)
        ->set('form.title', 'About us')->call('save');
    expect($about->refresh()->draft['title'])->toBe('About us');

    $page->call('discardDraft')->assertSet('form.title', 'About APXTRACT');
    expect($about->refresh()->hasDraft())->toBeFalse();

    $page->set('form.title', 'About us')->call('save')->set('form.title', 'About APXTRACT')->call('save');
    expect($about->refresh()->hasDraft())->toBeFalse();
});

it('adds, publishes, unpublishes and trashes Help articles; site pages stay put', function () {
    $admin = userWithRole(Role::Admin);

    Livewire::actingAs($admin)->test(Pages::class)
        ->call('create')
        ->set('form.title', 'Change your password')
        ->set('form.summary', 'How to change or set a password.')
        ->set('form.section', 'getting-started')
        ->set('form.body', 'Open your account page.')
        ->call('save')->assertHasNoErrors()
        ->assertSet('slug', 'change-your-password');

    $this->get('/help/change-your-password')->assertNotFound();

    $page = Livewire::actingAs($admin)->withQueryParams(['page' => 'change-your-password'])->test(Pages::class)->call('publish');
    $this->get('/help/change-your-password')->assertOk()->assertSee('Open your account page.');

    $page->call('unpublish');
    $this->get('/help/change-your-password')->assertNotFound();

    $page->call('delete');
    expect(Page::onlyTrashed()->where('slug', 'change-your-password')->exists())->toBeTrue();

    Livewire::actingAs($admin)->test(Trash::class)->assertSee('Change your password')
        ->call('restore', 'pages', Page::onlyTrashed()->where('slug', 'change-your-password')->value('id'));
    expect(Page::where('slug', 'change-your-password')->exists())->toBeTrue();

    Livewire::actingAs($admin)->withQueryParams(['page' => 'privacy'])->test(Pages::class)->call('unpublish')->assertForbidden();
    Livewire::actingAs($admin)->withQueryParams(['page' => 'privacy'])->test(Pages::class)->call('delete')->assertForbidden();
});

it('reorders Help articles within a topic', function () {
    $admin = userWithRole(Role::Admin);

    Livewire::actingAs($admin)->withQueryParams(['page' => 'after-you-book'])->test(Pages::class)->call('move', -1);

    expect(Page::where('section', 'consultations')->orderBy('sort')->pluck('slug')->all())->toBe(['after-you-book', 'book-a-consultation']);
});

it('keeps the pages editor to people with the permission', function () {
    $this->actingAs(userWithRole(Role::Client))->get('/dashboard/pages')->assertForbidden();
    $this->actingAs(userWithRole(Role::Staff))->get('/dashboard/pages')->assertOk()->assertSee('Privacy notice');

    Livewire::actingAs(userWithRole(Role::Analyst))->withQueryParams(['page' => 'terms'])->test(Pages::class)->assertForbidden();
});

it('states the current upload limits in Help, read from Settings (FR-42)', function () {
    app(Settings::class)->save(['uploads.photo_mb' => 7, 'uploads.model_mb' => 33]);
    $this->get('/help/listing-media')->assertOk()->assertSee('up to 7 MB')->assertSee('up to 33 MB')->assertDontSee('{uploads.');
});
