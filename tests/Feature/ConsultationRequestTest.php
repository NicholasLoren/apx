<?php

use App\Enums\ConsultationStatus;
use App\Enums\MeetingMode;
use App\Enums\Role;
use App\Livewire\Consultations\RequestForm;
use App\Models\Consultation;
use App\Models\District;
use App\Notifications\ConsultationReceived;
use App\Support\PersonalData;
use App\Support\Settings\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(fn () => RateLimiter::clear('consultation:127.0.0.1'));

it('rejects an incomplete request and marks the fields invalid', function () {
    Livewire::test(RequestForm::class)
        ->set('email', 'not-an-email')
        ->call('submit')
        ->assertHasErrors(['name' => 'required', 'email' => 'email', 'service' => 'required', 'details' => 'required', 'date' => 'required', 'time' => 'required'])
        ->assertSee('aria-invalid="true"', false)
        ->assertSet('sent', false);

    expect(Consultation::count())->toBe(0);
});

it('stores a valid request from a guest (FR-60)', function () {
    Livewire::test(RequestForm::class, ['source' => 'home'])
        ->set('name', 'Amina Nakato')
        ->set('email', 'amina@example.com')
        ->set('service', 'geology')
        ->set('details', 'Copper prospect near Kasese, need a sampling plan.')
        ->set('date', now('Africa/Kampala')->addWeek()->toDateString())->set('time', '09:00')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('sent', true)
        ->assertSee('Request received');

    expect(Consultation::sole())
        ->name->toBe('Amina Nakato')
        ->service->toBe('geology')
        ->status->toBe(ConsultationStatus::New)
        ->source->toBe('home')
        ->user_id->toBeNull();
});

it('links a signed-in user and pre-fills their details', function () {
    $user = userWithRole(Role::Client);

    Livewire::actingAs($user)->test(RequestForm::class)
        ->assertSet('email', $user->email)
        ->set('service', 'compliance')
        ->set('details', 'Need help renewing an exploration licence.')
        ->set('date', now('Africa/Kampala')->addWeek()->toDateString())->set('time', '09:00')
        ->call('submit')
        ->assertHasNoErrors();

    expect(Consultation::sole()->user_id)->toBe($user->id);
});

it('rejects services that are not offered', function () {
    Livewire::test(RequestForm::class)
        ->set('service', 'weapons')
        ->call('submit')
        ->assertHasErrors(['service' => 'in']);
});

it('cannot change the locked source from the browser', function () {
    Livewire::test(RequestForm::class)->set('source', 'spoofed');
})->throws(Exception::class);

it('limits repeated submissions', function () {
    $form = fn () => Livewire::test(RequestForm::class)
        ->set('name', 'Amina Nakato')->set('email', 'amina@example.com')
        ->set('service', 'geology')->set('details', 'Copper prospect near Kasese, need a sampling plan.')
        ->set('date', now('Africa/Kampala')->addWeek()->toDateString())->set('time', '09:00')
        ->call('submit');

    foreach (range(1, 5) as $i) {
        $form()->assertHasNoErrors();
    }
    $form()->assertHasErrors('details');

    expect(Consultation::count())->toBe(5);
});

it('takes the professional, time and place the client would like (FR-63)', function () {
    District::firstOrCreate(['slug' => 'kasese'], ['name' => 'Kasese']);
    $day = now('Africa/Kampala')->addWeek()->toDateString();
    app(Settings::class)->save(['general.consultation_fee' => 'First call free']);

    Livewire::test(RequestForm::class)
        ->assertSee('First call free')
        ->set('name', 'Amina Nakato')->set('email', 'amina@example.com')->set('service', 'geology')
        ->set('expert', 'mine-surveyor')->set('details', 'Boundary survey for a copper claim near Kilembe.')
        ->set('date', $day)->set('time', '14:00')->set('mode', 'physical')
        ->call('submit')->assertHasErrors(['district' => 'required_if'])
        ->set('district', 'kasese')->call('submit')->assertHasNoErrors()->assertSet('sent', true);

    $c = Consultation::sole();
    expect($c->expertLabel())->toBe('Mine surveyor')
        ->and($c->preferred_at->toDateTimeString())->toBe($day.' 11:00:00') // Kampala is UTC+3
        ->and($c->preferredTime())->toContain('14:00')
        ->and($c->mode)->toBe(MeetingMode::InPerson)
        ->and($c->meeting())->toBe('In person, Kasese')
        ->and($c->fee_shown)->toBe('First call free')
        ->and($c->booked_for)->toBeNull(); // a request, not a booking

    $staff = userWithRole(Role::Staff);
    expect((new ConsultationReceived($c))->toMail($staff)->introLines)->toContain('Professional: Mine surveyor', 'Meeting: In person, Kasese');
    $this->actingAs($staff)->get(route('dashboard.consultations.show', $c))->assertOk()
        ->assertSeeInOrder(['Mine surveyor', 'Preferred time', 'In person, Kasese', 'First call free', 'Not booked yet']);

    app(PersonalData::class)->anonymiseConsultations(Consultation::query());
    expect($c->fresh())->preferred_at->toBeNull()->district_id->toBeNull();
});

it('refuses dates that are past, today or too far ahead, and times or professionals not offered', function () {
    $tz = 'Africa/Kampala';
    $form = Livewire::test(RequestForm::class);
    foreach ([now($tz)->subDay(), now($tz), now($tz)->addMonths(7)] as $day) {
        $form->set('date', $day->toDateString())->assertHasErrors('date');
    }
    $form->set('date', now($tz)->addDay()->toDateString())->assertHasNoErrors('date')
        ->set('time', '03:00')->assertHasErrors('time')
        ->set('expert', 'wizard')->assertHasErrors('expert')
        ->set('mode', 'telepathy')->assertHasErrors('mode');
});

it('does not keep a district for an online meeting, and says the fee is quoted when none is set', function () {
    District::firstOrCreate(['slug' => 'kasese'], ['name' => 'Kasese']);
    Livewire::test(RequestForm::class)->assertSee('we quote it before you confirm')
        ->set('name', 'Amina Nakato')->set('email', 'amina@example.com')->set('service', 'geology')
        ->set('details', 'Copper prospect near Kasese, need a sampling plan.')
        ->set('date', now('Africa/Kampala')->addWeek()->toDateString())->set('time', '09:00')
        ->set('mode', 'physical')->set('district', 'kasese')->set('mode', 'virtual')
        ->call('submit')->assertHasNoErrors();

    expect(Consultation::sole())->district_id->toBeNull()->expert->toBeNull()->fee_shown->toBeNull();
});

it('takes an optional phone number and files with a request, shown only to the client and the team (FR-60)', function () {
    Storage::fake('local');
    $client = userWithRole(Role::Client);
    $admin = userWithRole(Role::Admin);

    Livewire::actingAs($client)->test(RequestForm::class)
        ->set('phone', '+256 77 212 3456')
        ->set('files', [UploadedFile::fake()->create('licence.exe', 10, 'application/x-msdownload')])
        ->assertHasErrors('files')->assertSee('licence.exe: Attach PDFs or photos')->assertCount('files', 0)
        ->set('files', array_map(fn ($i) => UploadedFile::fake()->create("r$i.pdf", 10, 'application/pdf'), range(1, 6)))
        ->assertSee('Attach up to 5 files.')->assertCount('files', 5)
        ->call('removeFile', 0)->assertCount('files', 4)->assertHasNoErrors()
        ->set('files', [])
        ->set('files', [UploadedFile::fake()->createWithContent('Assay report.pdf', "%PDF-1.4\n%%EOF\n"), UploadedFile::fake()->image('adit.jpg', 800, 600)])
        ->assertHasNoErrors()->assertCount('files', 2)
        ->set('service', 'geology')
        ->set('details', 'Copper prospect near Kasese, need a sampling plan.')
        ->set('date', now('Africa/Kampala')->addWeek()->toDateString())->set('time', '09:00')
        ->call('submit')
        ->assertHasNoErrors()->assertSet('sent', true)->assertSet('files', []);

    $c = Consultation::sole();
    $files = $c->getMedia('files');
    expect($c->phone)->toBe('+256772123456')
        ->and($files->pluck('name')->all())->toBe(['Assay report', 'adit'])
        ->and($files->first()->disk)->toBe('local');

    $url = route('dashboard.consultations.file', [$c, $files->first()->uuid]);
    $this->actingAs($admin)->get(route('dashboard.consultations.show', $c))->assertOk()
        ->assertSee('Assay report.pdf')->assertSee('tel:+256772123456', false);
    $this->actingAs($admin)->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertDownload('Assay report.pdf');
    $this->actingAs($client)->get($url)->assertOk();
    $this->actingAs(userWithRole(Role::Client))->get($url)->assertNotFound();
    auth()->logout();
    $this->get($url)->assertRedirect(route('login'));

    // Another consultation's file id does not open through this one.
    $other = Consultation::create(['name' => 'B', 'email' => 'b@example.com', 'service' => 'geology', 'details' => 'x']);
    $this->actingAs($admin)->get(route('dashboard.consultations.file', [$other, $files->first()->uuid]))->assertNotFound();
});

it('removes the phone number and files when a request is anonymised or purged from the trash', function () {
    Storage::fake('local');
    $c = Consultation::create(['name' => 'A', 'email' => 'a@example.com', 'phone' => '+256772123456', 'service' => 'geology', 'details' => 'x']);
    $c->addMedia(UploadedFile::fake()->createWithContent('report.pdf', "%PDF-1.4\n%%EOF\n"))->toMediaCollection('files');
    $path = $c->getFirstMedia('files')->getPathRelativeToRoot();
    Storage::disk('local')->assertExists($path);

    app(PersonalData::class)->anonymiseConsultations(Consultation::whereKey($c->id));
    expect($c->fresh()->phone)->toBeNull()->and($c->fresh()->getMedia('files'))->toBeEmpty();
    Storage::disk('local')->assertMissing($path);

    $trashed = Consultation::create(['name' => 'B', 'email' => 'b@example.com', 'service' => 'geology', 'details' => 'x']);
    $trashed->addMedia(UploadedFile::fake()->createWithContent('map.pdf', "%PDF-1.4\n%%EOF\n"))->toMediaCollection('files');
    $path = $trashed->getFirstMedia('files')->getPathRelativeToRoot();
    $trashed->delete();
    Consultation::onlyTrashed()->whereKey($trashed->id)->update(['deleted_at' => now()->subYears(2)]);

    $this->artisan('apx:prune-personal-data')->assertSuccessful();
    expect(Consultation::withTrashed()->find($trashed->id))->toBeNull();
    Storage::disk('local')->assertMissing($path);
});
