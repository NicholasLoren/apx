<?php

use App\Enums\ConsultationStatus;
use App\Enums\Role;
use App\Livewire\Consultations\RequestForm;
use App\Models\Consultation;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

beforeEach(fn () => RateLimiter::clear('consultation:127.0.0.1'));

it('rejects an incomplete request and marks the fields invalid', function () {
    Livewire::test(RequestForm::class)
        ->set('email', 'not-an-email')
        ->call('submit')
        ->assertHasErrors(['name' => 'required', 'email' => 'email', 'service' => 'required', 'details' => 'required'])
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
        ->call('submit');

    foreach (range(1, 5) as $i) {
        $form()->assertHasNoErrors();
    }
    $form()->assertHasErrors('details');

    expect(Consultation::count())->toBe(5);
});
