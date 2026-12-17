<?php

use App\Enums\Role;
use App\Livewire\Dashboard\Pages;
use App\Livewire\Dashboard\Trash;
use App\Models\AuditLog;
use App\Models\Page;
use App\Support\Content\Markdown;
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

    $this->get('/help')->assertOk()->assertSeeInOrder(['Accounts and getting started', 'Consultations and services', 'Listing and selling'])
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
