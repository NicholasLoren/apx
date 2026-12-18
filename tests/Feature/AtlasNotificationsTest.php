<?php

use App\Enums\Role;
use App\Livewire\Dashboard\Atlas;
use App\Livewire\Dashboard\Notifications;
use App\Models\AuditLog;
use App\Models\District;
use App\Models\Export;
use App\Models\Mineral;
use App\Notifications\ExportReady;
use App\Support\GlbFile;
use App\Support\HomeContent;
use App\Support\PersonalData;
use Database\Seeders\MineralsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('serves the public atlas from the database', function () {
    expect(Mineral::count())->toBe(14); // loaded by the migration
    District::create(['slug' => 'kasese', 'name' => 'Kasese']);
    app(MineralsSeeder::class)->run(); // links minerals once districts exist (FR-22)

    $this->get('/atlas')->assertOk()->assertSee('Copper')->assertSee('Energy-transition minerals');
    $this->get('/atlas/copper')->assertOk()->assertSee('6.5 Mt @ 1.77% Cu')->assertSee('Kasese');

    Mineral::where('slug', 'copper')->update(['published' => false]);
    HomeContent::forgetAtlas();
    $this->get('/atlas/copper')->assertNotFound();
    $this->get('/login')->assertOk(); // its specimen panel falls back to another mineral
});

it('lets atlas editors change content, records it, and keeps everyone else out', function () {
    $kasese = District::firstOrCreate(['slug' => 'kasese'], ['name' => 'Kasese']);
    $hoima = District::firstOrCreate(['slug' => 'hoima'], ['name' => 'Hoima']);
    $analyst = userWithRole(Role::Analyst);

    $page = Livewire::actingAs($analyst)->withQueryParams(['mineral' => 'copper'])->test(Atlas::class)
        ->assertSet('form.name', 'Copper')
        ->set('form.resource', '7.1 Mt @ 1.8% Cu')->set('form.source', '')->call('save')->assertHasErrors('form.source') // FR-21: a stated resource needs its source
        ->set('form.source', 'DGSM inventory, 2024')
        ->set('form.summary', "Mined at Kilembe.\n\nTailings remain.")
        ->set('form.districts', [(string) $kasese->id, (string) $hoima->id])
        ->call('save')->assertHasNoErrors();

    $copper = Mineral::where('slug', 'copper')->first();
    expect($copper->resource)->toBe('7.1 Mt @ 1.8% Cu')->and($copper->districts->pluck('name')->all())->toBe(['Hoima', 'Kasese'])
        ->and($copper->updated_by)->toBe($analyst->id)
        ->and(AuditLog::where('action', 'mineral.updated')->sole()->meta['changes']['resource']['to'])->toBe('7.1 Mt @ 1.8% Cu')
        ->and(AuditLog::where('action', 'mineral.updated')->sole()->meta['changes']['districts']['to'])->toBe(['Hoima', 'Kasese']);
    $this->get('/atlas/copper')->assertSee('7.1 Mt @ 1.8% Cu')->assertSee('DGSM inventory, 2024')->assertSee('Mined at Kilembe.');

    // Unknown districts and stages are refused.
    $page->set('form.districts', ['999999'])->set('form.stage', 'gossip')->call('save')
        ->assertHasErrors(['form.districts.0', 'form.stage']);

    // Adding one.
    $page->call('create')->set('form.name', 'Nickel')->set('form.formula', 'Ni')
        ->set('form.mineral_group_id', (string) $copper->mineral_group_id)->set('form.stage', 'exploration')
        ->call('save')->assertHasNoErrors()->assertSet('slug', 'nickel');
    $this->get('/atlas/nickel')->assertOk()->assertSee('Exploration required');

    // Analysts may not delete; clients may not even look.
    $page->call('delete')->assertForbidden();
    Livewire::actingAs(userWithRole(Role::Client))->test(Atlas::class)->assertForbidden();
    $this->actingAs(userWithRole(Role::Client))->get('/dashboard/atlas')->assertForbidden();
});

it('only removes a mineral no listing is tagged with', function () {
    $admin = userWithRole(Role::Admin);
    $listing = settingsListing();
    $listing->minerals()->attach(Mineral::where('slug', 'copper')->value('id'));

    Livewire::actingAs($admin)->withQueryParams(['mineral' => 'copper'])->test(Atlas::class)->call('delete');
    expect(Mineral::where('slug', 'copper')->exists())->toBeTrue();

    Livewire::actingAs($admin)->withQueryParams(['mineral' => 'marble'])->test(Atlas::class)->call('delete');
    expect(Mineral::where('slug', 'marble')->exists())->toBeFalse()
        ->and(AuditLog::where('action', 'mineral.deleted')->count())->toBe(1);
});

it('keeps notifications for the bell and the Notifications page, each person only their own', function () {
    $user = userWithRole(Role::Lister);
    $other = userWithRole(Role::Lister);
    $export = Export::create(['user_id' => $user->id, 'component' => 'x', 'name' => 'listings', 'permission' => 'listings.export', 'format' => 'csv', 'state' => [], 'rows' => 12, 'expires_at' => now()->addDays(7)]);
    $user->notify(new ExportReady($export));
    $note = $user->notifications()->sole();

    $this->actingAs($user)->get('/dashboard')->assertSee('Your export is ready')->assertSee('All notifications');
    $this->actingAs($user)->get('/dashboard/notifications')->assertOk()->assertSee('Listings, 12 rows, CSV');

    // Someone else can neither open nor change it.
    $this->actingAs($other)->get(route('dashboard.notifications.open', $note->id))->assertNotFound();
    Livewire::actingAs($other)->test(Notifications::class)->call('delete', $note->id)->assertNotFound();

    $this->actingAs($user)->get(route('dashboard.notifications.open', $note->id))->assertRedirect(route('dashboard.exports'));
    expect($note->fresh()->read_at)->not->toBeNull();

    Livewire::actingAs($user)->test(Notifications::class)->call('toggleRead', $note->id)->call('markAllRead');
    expect($user->unreadNotifications()->count())->toBe(0);

    app(PersonalData::class)->erase($user);
    expect(DB::table('notifications')->count())->toBe(0);
});

it('takes a checked 3D model for a mineral and shows it on the mineral page (T-21)', function () {
    Storage::fake('public');
    $analyst = userWithRole(Role::Analyst);

    $page = Livewire::actingAs($analyst)->withQueryParams(['mineral' => 'copper'])->test(Atlas::class)
        ->set('model3d', UploadedFile::fake()->createWithContent('copper.glb', 'not really a model'))->assertHasErrors('model3d')
        ->set('model3d', UploadedFile::fake()->createWithContent('copper.glb', GlbFile::sample()))->assertHasNoErrors();
    expect(Mineral::where('slug', 'copper')->first()->modelFile())->not->toBeNull()
        ->and(AuditLog::where('action', 'mineral.model_changed')->count())->toBe(1);
    $this->get('/atlas/copper')->assertOk()->assertSee('View in 3D');

    $page->call('removeModel');
    expect(Mineral::where('slug', 'copper')->first()->modelFile())->toBeNull();
    $this->get('/atlas/copper')->assertDontSee('View in 3D');
});
