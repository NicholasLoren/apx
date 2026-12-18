<?php

use App\Enums\Role;
use App\Livewire\Consultations\RequestForm;
use App\Livewire\Dashboard\Services;
use App\Models\AuditLog;
use App\Models\Consultation;
use App\Models\ListOption;
use App\Models\Mineral;
use App\Models\Page;
use App\Models\Service;
use Database\Seeders\ListOptionsSeeder;
use Database\Seeders\ServicesSeeder;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

it('loads the two families and their offerings from the mock-up (FR-10)', function () {
    expect(Service::where('family', 'core')->pluck('title')->all())->toBe([
        'Exploration geology', 'Geological modelling and reserve estimation', 'Mineral processing and beneficiation', 'Field assessment and report',
    ]);
    expect(Service::where('family', 'governance')->count())->toBe(6);

    $this->get('/services')->assertOk()->assertSeeInOrder(['Exploration geology', 'Supply-chain traceability', 'Project management']);
    $this->get('/services/core')->assertOk()->assertSee('Field assessment and report')->assertDontSee('Supply-chain traceability');
    $this->get('/services/governance')->assertOk()->assertSee('Supply-chain traceability')->assertDontSee('Exploration geology');
});

it('shows an offering with its activities, packages, minerals, standards and booking form (FR-11, FR-12)', function () {
    $this->get('/services/exploration-geology')->assertOk()
        ->assertSeeInOrder(['Desktop study of existing reports', 'Trenching and pitting'])
        ->assertSee('Field reconnaissance')->assertSee('4–8 weeks')->assertSee('Quote')
        ->assertSee('JORC Code (2012)')
        ->assertSee(route('atlas.show', 'copper'))
        ->assertSeeLivewire(RequestForm::class);

    Livewire::test(RequestForm::class, ['source' => 'service:exploration-geology', 'preselect' => 'geology'])
        ->assertSet('service', 'geology')
        ->dispatch('choose-package', name: 'Desktop study')
        ->assertSet('details', 'I am interested in the package “Desktop study”.')
        ->dispatch('choose-package', name: 'Desktop study')
        ->assertSet('details', 'I am interested in the package “Desktop study”.')
        ->set('name', 'Amina Nakato')->set('email', 'amina@example.com')
        ->set('date', now('Africa/Kampala')->addWeek()->toDateString())->set('time', '09:00')
        ->call('submit')->assertHasNoErrors();

    expect(Consultation::latest('id')->first())->source->toBe('service:exploration-geology');
});

it('hides unpublished offerings and their minerals that left the atlas', function () {
    Service::where('slug', 'esg')->update(['published' => false]);
    Mineral::where('slug', 'copper')->update(['published' => false]);

    $this->get('/services/esg')->assertNotFound();
    $this->get('/services/governance')->assertDontSee('Environmental, social and governance');
    $this->get('/services/exploration-geology')->assertOk()->assertDontSee(route('atlas.show', 'copper'));
});

it('lets staff edit and reorder activities and packages, and records it (FR-11)', function () {
    app(ListOptionsSeeder::class)->run();
    $staff = userWithRole(Role::Staff);
    $copper = Mineral::where('slug', 'copper')->value('id');

    Livewire::actingAs($staff)->withQueryParams(['service' => 'field-assessment-and-report'])->test(Services::class)
        ->assertSet('form.title', 'Field assessment and report')
        ->call('addActivity')
        ->set('form.activities.5', 'Drone survey of workings')
        ->call('moveItem', 'activities', 5, -1)
        ->call('removeItem', 'activities', 0)
        ->call('addPackage')
        ->set('form.packages.1.title', 'Second opinion')
        ->set('form.packages.1.scope', "Desk review of a seller's report\n\nWritten opinion")
        ->set('form.packages.1.amount', '1250')
        ->set('form.packages.1.currency', 'USD')
        ->call('moveItem', 'packages', 1, -1)
        ->set('form.minerals', [(string) $copper])
        ->set('form.standards', ['JORC Code (2012)']) // FR-120: picked from the Standards list
        ->call('save')->assertHasNoErrors();

    $service = Service::where('slug', 'field-assessment-and-report')->first();
    expect($service->activities->pluck('title')->all())->toBe([
        'Check samples with chain of custody', 'Photographic and GPS record', 'Licence boundary and access check', 'Drone survey of workings', 'Written assessment report',
    ])
        ->and($service->packages->pluck('title')->all())->toBe(['Second opinion', 'Site visit and report'])
        ->and($service->packages->first())->scope->toBe(["Desk review of a seller's report", 'Written opinion'])->price_minor->toBe(125000)
        ->and($service->minerals->pluck('slug')->all())->toBe(['copper'])
        ->and($service->standards)->toBe(['JORC Code (2012)'])
        ->and($service->updated_by)->toBe($staff->id);

    expect(AuditLog::where('action', 'service.updated')->first()->meta['changes'])->toHaveKeys(['activities', 'packages', 'minerals', 'standards']);
    $this->get('/services/field-assessment-and-report')->assertSee('From $1,250')->assertSeeInOrder(['Second opinion', 'Site visit and report']);
});

it('validates packages and keeps reserved addresses free', function () {
    $admin = userWithRole(Role::Admin);

    Livewire::actingAs($admin)->test(Services::class)
        ->call('create')
        ->set('form.title', 'Core')->set('form.category', 'geophysics')
        ->set('form.summary', 'A test offering.')
        ->call('addPackage')
        ->call('save')->assertHasErrors(['form.packages.0.title', 'form.packages.0.scope'])
        ->set('form.packages.0.title', 'Basic')->set('form.packages.0.scope', 'One thing')
        ->call('save')->assertHasNoErrors();

    expect(Service::where('title', 'Core')->value('slug'))->toBe('core-2');
    $this->get('/services/core')->assertSee('Core services'); // still the family page
});

it('reorders offerings within a family', function () {
    $admin = userWithRole(Role::Admin);

    Livewire::actingAs($admin)->withQueryParams(['service' => 'esg'])->test(Services::class)->call('move', -1);

    expect(Service::where('family', 'governance')->ordered()->pluck('slug')->take(3)->all())
        ->toBe(['supply-chain-traceability', 'esg', 'regulatory-compliance-and-due-diligence']);
});

it('lets only permitted people open, change or remove services', function () {
    $client = userWithRole(Role::Client);
    $staff = userWithRole(Role::Staff);

    $this->actingAs($client)->get('/dashboard/services')->assertForbidden();
    $this->actingAs($staff)->get('/dashboard/services')->assertOk()->assertSee('Exploration geology');

    Livewire::actingAs($staff)->test(Services::class)->call('create')->assertForbidden();
    Livewire::actingAs($staff)->withQueryParams(['service' => 'esg'])->test(Services::class)->call('delete')->assertForbidden();

    Livewire::actingAs(userWithRole(Role::Admin))->withQueryParams(['service' => 'esg'])->test(Services::class)->call('delete');
    expect(Service::where('slug', 'esg')->exists())->toBeFalse()
        ->and(AuditLog::where('action', 'service.deleted')->exists())->toBeTrue();
});

it('presents the six project management benefits with a booking form tagged PM (FR-90)', function () {
    $this->get('/services/project-management')->assertOk()
        ->assertSee('Project management</h1>', false)
        ->assertSeeInOrder(['Industrial expertise', 'Time saved', 'Cost savings', 'Customisation', 'Integration with your team', 'Transparency'])
        ->assertSee('href="#book"', false)
        ->assertSeeLivewire(RequestForm::class);

    Livewire::test(RequestForm::class, ['source' => 'service:project-management', 'preselect' => 'project-management'])
        ->assertSet('service', 'project-management');
});

it('presents the sourcing flow, the three reasons and a call tagged Sourcing (FR-100)', function () {
    $this->get('/services/expert-sourcing')->assertOk()
        ->assertSeeInOrder(['Describe the job', 'Get recommendations', 'Hire from the shortlist'])
        ->assertSeeInOrder(['Checked professionals', 'Local knowledge', 'One contract, less risk'])
        ->assertSee('Schedule a call')
        ->assertSeeLivewire(RequestForm::class);

    Livewire::test(RequestForm::class, ['source' => 'service:expert-sourcing', 'preselect' => 'expert-sourcing'])
        ->assertSet('service', 'expert-sourcing');
});

it('applies the owner’s wording to seeded text and leaves staff edits alone (T-40)', function () {
    $migration = require database_path('migrations/2026_12_17_191000_apply_owner_wording.php');
    $policy = Service::where('slug', 'policy-advisory-and-capacity-building')->firstOrFail();
    $asm = Service::where('slug', 'asm-formalisation-and-support')->firstOrFail();
    $privacy = Page::where('slug', 'privacy')->firstOrFail();

    $policy->update(['summary' => 'Research, policy advice and training for government, development partners and industry bodies.']);
    $asm->update(['summary' => 'Rewritten by staff.']);
    $old = '| You request a consultation | Name, work email, the service you chose and your project details | To answer. |';
    DB::table('pages')->where('id', $privacy->id)->update(['body' => $old, 'draft' => json_encode(['title' => 'Mine', 'body' => "Draft\n".$old])]);

    $migration->up();

    expect($policy->fresh()->summary)->toBe('Research, policy advice and training for development partners and industry bodies.')
        ->and($asm->fresh()->summary)->toBe('Rewritten by staff.')
        ->and($privacy->fresh()->body)->toContain('the time you would like')
        ->and($privacy->fresh()->draft['body'])->toStartWith('Draft')->toContain('the time you would like')
        ->and($privacy->fresh()->draft['title'])->toBe('Mine');
});

it('groups the catalogue by category and hides empty ones (FR-14)', function () {
    expect(Service::pluck('category', 'slug')->all())->toEqual(ServicesSeeder::CATEGORIES);

    $this->get('/services')->assertOk()
        ->assertSeeInOrder(['Geological services', 'Field assessment and report', 'Mineral exploration', 'Exploration geology', 'Resource evaluation'])
        ->assertDontSee('Geophysics')->assertDontSee('Other services');

    Service::where('slug', 'esg')->update(['category' => null]);
    ListOption::where('list', 'service-categories')->where('slug', 'asm-technical-support')->first()->update(['hidden' => true]);
    $this->get('/services')->assertSeeInOrder(['Other services', 'Environmental, social and governance', 'ASM formalisation and support']);
    $this->get('/services/exploration-geology')->assertSee('Mineral exploration'); // the eyebrow
    $this->get('/services/core')->assertOk(); // family pages stay
});

it('makes staff choose a category when they edit an offering', function () {
    Service::where('slug', 'esg')->update(['category' => null]);

    Livewire::actingAs(userWithRole(Role::Staff))->withQueryParams(['service' => 'esg'])->test(Services::class)
        ->call('save')->assertHasErrors(['form.category' => 'required'])
        ->set('form.category', 'geophysics')->call('save')->assertHasNoErrors();

    expect(Service::where('slug', 'esg')->value('category'))->toBe('geophysics');
    $this->get('/services')->assertSee('Geophysics');
});

it('takes standards only from the Standards list (FR-120)', function () {
    app(ListOptionsSeeder::class)->run();
    Livewire::actingAs(userWithRole(Role::Staff))->withQueryParams(['service' => 'field-assessment-and-report'])->test(Services::class)
        ->set('form.standards', ['Made-up Code 2099'])->call('save')->assertHasErrors('form.standards.0');
});
