<?php

use App\Enums\Role;
use App\Models\Page;
use App\Support\Content\Help;
use App\Support\Content\Markdown;
use App\Support\Settings\Settings;
use Database\Seeders\MineralsSeeder;
use Database\Seeders\PagesSeeder;
use Database\Seeders\TaxonomySeeder;

beforeEach(function () {
    seedRoles();
    app(TaxonomySeeder::class)->run();
    app(MineralsSeeder::class)->run();
});

it('has a published article behind every screen the help icon points to (FR-03)', function () {
    foreach (array_unique(Help::ROUTES) as $slug) {
        expect(Page::where('kind', 'help')->where('slug', $slug)->exists())->toBeTrue("No help article '$slug'");
    }
    expect(Help::slugFor('dashboard.orders.show'))->toBe('exchange-orders')
        ->and(Help::slugFor('dashboard'))->toBe('your-dashboard')
        ->and(Help::slugFor('home'))->toBeNull();
});

it('shows team guides to team members only, in the Help Center, articles and search', function () {
    $guide = Page::where('slug', 'team-moderation')->firstOrFail();
    expect($guide->published_at)->not->toBeNull();

    $this->get('/help')->assertOk()->assertSee('Orders on the exchange')->assertDontSee('For the APXTRACT team');
    $this->get('/help/team-moderation')->assertNotFound();
    $this->actingAs(userWithRole(Role::Client))->get('/help/team-moderation')->assertNotFound();
    $this->get('/search?q=moderation&type=help')->assertDontSee($guide->title);

    $staff = userWithRole(Role::Staff);
    $this->actingAs($staff)->get('/help')->assertSee('For the APXTRACT team')->assertSee($guide->title);
    $this->actingAs($staff)->get('/help/team-moderation')->assertOk()->assertSee('Listing moderation');
});

it('links every article only to pages that exist', function () {
    $admin = userWithRole(Role::Admin);
    $paths = [];
    foreach (Page::where('kind', 'help')->get() as $page) {
        preg_match_all('/href="(\/[^"#?]*)/', $page->html(), $m);
        foreach ($m[1] as $path) {
            $paths[$path][] = $page->slug;
        }
        expect($page->html())->not->toMatch('/\{[a-z]+\.[a-z_]+\}/'); // every placeholder resolved
    }
    expect($paths)->not->toBeEmpty();

    foreach ($paths as $path => $from) {
        $status = $this->actingAs($admin)->get($path)->status();
        // Unpublished articles (KYC, payments) are linked ahead of opening: they exist, so they are fine.
        $draft = str_starts_with($path, '/help/') && Page::where('slug', substr($path, 6))->exists();
        expect($status === 200 || $draft)->toBeTrue("$path (linked from ".implode(', ', $from).") answers $status");
    }
});

it('puts a help icon in the header and a How this works link on dashboard screens', function () {
    $this->get('/marketplace')->assertOk()->assertSee(' Help</a>', false)->assertSee(route('help.show', 'how-apxtract-works'));

    $client = userWithRole(Role::Client);
    $this->actingAs($client)->get(route('dashboard.orders'))->assertOk()
        ->assertSee('How this works')->assertSee(route('help.show', 'exchange-orders'))->assertSee('aria-label="Help for this page"', false);
    // A screen whose article is for the team only sends others to the Help Center instead.
    expect(Help::url('team-moderation'))->toBe(route('help.index'));
});

it('shows screenshots that exist, sized, from this site only (FR-03)', function () {
    $images = 0;
    foreach (Page::where('kind', 'help')->get() as $page) {
        preg_match_all('/<img src="([^"]+)" alt="([^"]*)"( width="\d+" height="\d+")?/', $page->html(), $m, PREG_SET_ORDER);
        foreach ($m as [, $src, $alt, $sized]) {
            expect(is_file(public_path(ltrim($src, '/'))))->toBeTrue("$src in {$page->slug} is missing")
                ->and($alt)->not->toBe('', "$src in {$page->slug} has no alt text")
                ->and($sized ?? '')->not->toBe('', "$src in {$page->slug} has no size");
            $images++;
        }
    }
    expect($images)->toBeGreaterThanOrEqual(20);

    $html = Markdown::render("![Tracker](https://example.com/t.png)\n\n![Order](/images/help/order.webp \"An order\")");
    expect($html)->not->toContain('example.com')->toContain('<figure class="apx-shot"><img src="/images/help/order.webp" alt="Order" width="1280" height="800" loading="lazy"')
        ->toContain('<figcaption>An order</figcaption>');
});

it('shows guides to a feature only once an admin turns it on; the team always sees them', function () {
    app(PagesSeeder::class)->run();
    $this->get('/help/fees-and-commission')->assertNotFound();
    $this->get('/help/identity-checks')->assertNotFound();
    $this->get('/help')->assertDontSee('Fees and commission');

    app(Settings::class)->save(['commission.enabled' => true, 'kyc.open' => true]);
    $this->get('/help/fees-and-commission')->assertOk();
    $this->get('/help/identity-checks')->assertOk();
    $this->get('/help')->assertSee('Fees and commission');

    app(Settings::class)->save(['commission.enabled' => false]);
    $this->actingAs(userWithRole(Role::Staff))->get('/help/fees-and-commission')->assertOk();
});

it('turns links to a hidden feature guide into plain text', function () {
    app(PagesSeeder::class)->run();
    $this->get('/help/my-money')->assertOk()->assertSee('Fees and commission')->assertDontSee('href="/help/fees-and-commission"', false);
    app(Settings::class)->save(['commission.enabled' => true]);
    $this->get('/help/my-money')->assertSee('href="/help/fees-and-commission"', false);
});
