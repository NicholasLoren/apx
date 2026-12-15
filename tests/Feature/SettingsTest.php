<?php

use App\Enums\ListingStatus;
use App\Enums\Permission;
use App\Enums\Role;
use App\Livewire\Account\Avatar;
use App\Livewire\Dashboard\Listings;
use App\Livewire\Dashboard\Settings;
use App\Livewire\Marketplace\Enquire;
use App\Models\AuditLog;
use App\Models\District;
use App\Models\Export;
use App\Models\Inquiry;
use App\Models\Listing;
use App\Models\ListingType;
use App\Models\Setting;
use App\Notifications\ExportReady;
use App\Notifications\ListingDecided;
use App\Notifications\Mail;
use App\Support\Brand;
use App\Support\Format;
use App\Support\Settings\Catalogue;
use App\Support\Settings\Settings as Store;
use Carbon\CarbonImmutable;
use Database\Seeders\MineralsSeeder;
use Database\Seeders\TaxonomySeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('public');
    seedRoles();
});

function saveSettings(array $values): void
{
    app(Store::class)->save($values);
}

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

it('shows settings only to people with a settings permission, and lets each group be changed only with its own', function () {
    // Staff have no settings permission: no menu item, no screen.
    $this->actingAs(userWithRole(Role::Staff))->get(route('dashboard.settings'))->assertForbidden();

    // Admins see every group, including retention, but cannot change retention.
    $admin = userWithRole(Role::Admin);
    expect(Settings::visibleGroups($admin))->toBe(array_keys(Catalogue::GROUPS))
        ->and($admin->can(Permission::SettingsBranding->value))->toBeTrue()
        ->and($admin->can(Permission::SettingsRetention->value))->toBeFalse();
    $this->actingAs($admin)->get(route('dashboard.settings', ['tab' => 'retention']))->assertOk()
        ->assertSee('Changing them needs the permission');
    Livewire::actingAs($admin)->withQueryParams(['tab' => 'retention'])->test(Settings::class)
        ->set('values.trash_days', '5')->call('save')->assertForbidden();
    Livewire::actingAs($admin)->withQueryParams(['tab' => 'retention'])->test(Settings::class)->call('resetGroup')->assertForbidden();

    // A person with only the branding permission sees only branding, even when asking for another tab.
    $designer = userWithRole(Role::Client);
    $designer->givePermissionTo(Permission::SettingsBranding->value);
    expect(Settings::visibleGroups($designer))->toBe(['branding']);
    Livewire::actingAs($designer)->withQueryParams(['tab' => 'general'])->test(Settings::class)
        ->assertSet('group', 'branding')
        ->set('group', 'general')->assertForbidden();

    // Super admins change anything.
    Livewire::actingAs(userWithRole(Role::SuperAdmin))->withQueryParams(['tab' => 'retention'])->test(Settings::class)
        ->set('values.trash_days', '45')->call('save')->assertHasNoErrors();
    expect(setting('retention.trash_days'))->toBe(45)->and(config('privacy.trash_days'))->toBe(45);
});

it('checks values, saves only what changed, and records old and new values in the audit log', function () {
    $admin = userWithRole(Role::Admin);
    $page = Livewire::actingAs($admin)->withQueryParams(['tab' => 'formats'])->test(Settings::class);

    $page->set('values.thousands', '.')->set('values.decimal', '.')->call('save')->assertHasErrors('values.decimal');
    $page->set('values.decimal', ',')->set('values.currency', 'EUR')->call('save')->assertHasErrors('values.currency');
    $page->set('values.currencies', ['USD', 'UGX', 'EUR'])->set('values.currencies.3', 'XXX')->call('save')->assertHasErrors('values.currencies.3');
    $page->set('values.currencies', ['USD', 'UGX', 'EUR'])->set('values.date', 'd/m/Y')->call('save')->assertHasNoErrors();

    expect(Setting::pluck('key')->sort()->values()->all())->toBe(['formats.currencies', 'formats.currency', 'formats.date', 'formats.decimal', 'formats.thousands'])
        ->and(Format::number(1250000.5, 1))->toBe('1.250.000,5')
        ->and(Format::date(CarbonImmutable::create(2026, 12, 15, 12, 0, 0, 'UTC')))->toBe('15/12/2026');

    $log = AuditLog::where('action', 'settings.updated')->sole();
    expect($log->meta['group'])->toBe('formats')
        ->and($log->meta['changes']['thousands'])->toBe(['from' => ',', 'to' => '.']);

    Livewire::actingAs($admin)->withQueryParams(['tab' => 'branding'])->test(Settings::class)
        ->set('values.accent', 'red; } body { display:none')->call('save')->assertHasErrors('values.accent');
    Livewire::actingAs($admin)->withQueryParams(['tab' => 'exports'])->test(Settings::class)
        ->set('values.now_rows', '20000')->set('values.max_rows', '10000')->call('save')->assertHasErrors('values.now_rows');

    // Restoring defaults removes the saved values.
    $page->call('resetGroup');
    expect(Setting::count())->toBe(0)->and(Format::number(1250000.5, 1))->toBe('1,250,000.5')
        ->and(AuditLog::where('action', 'settings.reset')->exists())->toBeTrue();
});

it('puts the name, notice, colours and typefaces on every page', function () {
    saveSettings([
        'general.site_name' => 'Kampala Minerals', 'general.announcement' => 'Maintenance on Sunday from 06:00.',
        'branding.accent' => '#ffcc00', 'branding.font_body' => 'inter', 'branding.font_mono' => 'system-mono',
    ]);
    app(Store::class)->applyToConfig();

    $page = $this->get('/')->assertOk();
    $page->assertSee('<title>Kampala Minerals', false)->assertSee('Maintenance on Sunday from 06:00.')
        ->assertSee('--apx-cta:light-dark(#ffcc00, #2563eb)', false)->assertSee("'Inter Variable'", false);
    expect(Brand::ink('#ffcc00'))->toBe('#000000')->and(Brand::ink('#1d4ed8'))->toBe('#ffffff')
        ->and(Brand::fontEntries())->toBe(['resources/css/fonts/inter.css', 'resources/css/fonts/archivo.css']);
});

it('stores an uploaded logo as WebP and the site icon as PNGs in every size', function () {
    $admin = userWithRole(Role::Admin);
    $page = Livewire::actingAs($admin)->withQueryParams(['tab' => 'branding'])->test(Settings::class);

    $page->set('images.favicon', UploadedFile::fake()->image('icon.png', 40, 40))->assertHasErrors('images.favicon');
    $page->set('images.favicon', UploadedFile::fake()->image('icon.png', 600, 600))->assertHasNoErrors();
    $page->set('images.logo', UploadedFile::fake()->image('logo.png', 400, 100))->assertHasNoErrors();

    $icon = Setting::byKey('branding.favicon')->getFirstMedia('file');
    expect($icon->mime_type)->toBe('image/png')->and($icon->hasGeneratedConversion('icon32'))->toBeTrue()
        ->and(Setting::byKey('branding.logo')->getFirstMedia('file')->mime_type)->toBe('image/webp')
        ->and(setting('branding.logo'))->toStartWith('/storage/');

    $this->get('/')->assertSee('rel="apple-touch-icon"', false)->assertSee(setting('branding.logo'), false);

    $page->call('removeImage', 'logo');
    expect(setting('branding.logo'))->toBeNull();

    // A tab without pictures refuses one.
    Livewire::actingAs($admin)->withQueryParams(['tab' => 'general'])->test(Settings::class)
        ->set('images.site_name', UploadedFile::fake()->image('x.png', 100, 100))->assertStatus(422);
});

it('closes sign-up when it is turned off, while sign-in keeps working', function () {
    saveSettings(['general.registration_open' => false]);

    $this->get('/register')->assertNotFound();
    $this->post('/register', ['name' => 'New Person', 'email' => 'new@example.com', 'password' => 'a-Long-password-1', 'password_confirmation' => 'a-Long-password-1'])->assertNotFound();
    $this->get('/login')->assertOk();
});

it('sends optional emails only while they are turned on', function () {
    $user = userWithRole(Role::Lister);
    $export = Export::create(['user_id' => $user->id, 'component' => Listings::class, 'name' => 'listings', 'permission' => 'listings.export', 'format' => 'csv', 'state' => []]);

    expect((new ExportReady($export))->via($user))->toBe(['database', 'mail']);
    saveSettings(['notifications.export_ready' => false, 'notifications.listing_decided' => false, 'notifications.reply_to' => 'desk@example.com']);
    // The bell still gets them; only the email stops.
    expect((new ExportReady($export))->via($user))->toBe(['database'])
        ->and((new ListingDecided(new Listing))->via($user))->toBe(['database'])
        ->and(Mail::make()->replyTo)->toBe([['desk@example.com', null]]);
});

it('writes prices, numbers and file names the way the settings say', function () {
    app(TaxonomySeeder::class)->run();
    $listing = Listing::create(['owner_id' => userWithRole(Role::Lister)->id, 'listing_type_id' => ListingType::value('id'), 'title' => 'Tin concentrate, 2 t', 'body' => 'Tin concentrate from the Rwenzori.', 'price_minor' => 125000050, 'currency' => 'USD', 'price_unit' => 't']);
    expect($listing->priceLabel())->toBe('$1,250,000.50 /t');

    saveSettings(['formats.currency_display' => 'code', 'formats.thousands' => ' ', 'formats.decimal' => ',']);
    expect($listing->priceLabel())->toBe('USD 1 250 000,50 /t');
    $listing->forceFill(['price_minor' => 4500000, 'currency' => 'UGX'])->save();
    expect($listing->priceLabel())->toBe('UGX 4 500 000 /t');
});

it('starts Excel exports with the heading from Settings, and can leave the date out of file names', function () {
    saveSettings(['exports.organisation' => 'Kampala Minerals Ltd', 'exports.note' => 'For the board only.', 'exports.date_in_name' => false, 'exports.format' => 'xlsx']);
    $admin = userWithRole(Role::Admin);
    settingsListing('Second lot');

    $list = Livewire::actingAs($admin)->test(Listings::class)->call('openExport', [])->assertSet('exportFormat', 'xlsx');
    $download = $list->call('export')->effects['download'];
    $file = tempnam(sys_get_temp_dir(), 'x');
    file_put_contents($file, base64_decode($download['content']));
    $zip = new ZipArchive;
    $zip->open($file);
    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    unlink($file);

    expect($download['name'])->toBe('listings.xlsx')
        ->and($sheet)->toContain('Kampala Minerals Ltd')->toContain('For the board only.')->toContain('Exported by '.$admin->name)
        ->toContain('<pane ySplit="6" topLeftCell="A7"')->toContain('Second lot');
});

it('lets people add and remove their own profile photo, stored as a square WebP', function () {
    $user = userWithRole(Role::Client);
    Livewire::actingAs($user)->test(Avatar::class)
        ->set('photo', UploadedFile::fake()->image('me.jpg', 50, 50))->assertHasErrors('photo')
        ->set('photo', UploadedFile::fake()->image('me.jpg', 800, 600))->assertHasNoErrors();

    $media = $user->fresh()->getFirstMedia('avatar');
    expect($media->mime_type)->toBe('image/webp')->and($user->fresh()->avatarUrl())->toEndWith('-thumb.webp')
        ->and(AuditLog::where('action', 'user.avatar_changed')->where('subject_id', $user->id)->exists())->toBeTrue();

    $this->actingAs($user)->get(route('account'))->assertSee($user->fresh()->avatarUrl(), false);

    Livewire::actingAs($user)->test(Avatar::class)->call('remove');
    expect($user->fresh()->getFirstMedia('avatar'))->toBeNull();
});

it('stores enquiry phone numbers in international form and turns down ones that cannot exist', function () {
    $listing = settingsListing();
    $buyer = userWithRole(Role::Client);

    $form = Livewire::actingAs($buyer)->test(Enquire::class, ['listing' => $listing])
        ->set('body', 'Is the lot still available, and can I see the assay?');
    $form->set('phone', '+2561')->call('send')->assertHasErrors('phone');
    $form->set('phone', '0772 123456')->call('send')->assertHasNoErrors();

    expect(Inquiry::sole()->phone)->toBe('+256772123456');
});

it('sends security headers and limits sign-up and reset emails', function () {
    $this->get('/')->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

    foreach (range(1, 3) as $i) {
        $this->post('/forgot-password', ['email' => 'someone@example.com'])->assertStatus(302);
    }
    $this->post('/forgot-password', ['email' => 'someone@example.com'])->assertStatus(429);
});

it('escapes what visitors type before it goes into an email, so it cannot become a link', function () {
    expect(Mail::text('Hi [verify your account](https://evil.example)'))
        ->toBe('Hi \\[verify your account\\]\\(https://evil\\.example\\)');
});

it('turns down pictures so large they would exhaust memory', function () {
    Livewire::actingAs(userWithRole(Role::Client))->test(Avatar::class)
        ->set('photo', UploadedFile::fake()->image('huge.png', 12000, 200))->assertHasErrors('photo');
});

it('takes the time an Undo stays from Settings', function () {
    saveSettings(['general.undo_minutes' => 10]);
    $listing = settingsListing();
    $page = Livewire::actingAs(userWithRole(Role::Admin))->test(Listings::class)->call('trash', $listing->id);
    expect($page->get('undoUntil'))->toBeGreaterThan(now()->addMinutes(9)->timestamp);
    $page->assertDispatched('toast', fn ($name, $params) => ($params['until'] ?? 0) === $page->get('undoUntil'));
});
