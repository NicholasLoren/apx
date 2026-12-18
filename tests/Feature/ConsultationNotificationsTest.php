<?php

use App\Enums\Role;
use App\Livewire\Consultations\RequestForm;
use App\Livewire\Dashboard\ConsultationRecord;
use App\Models\Consultation;
use App\Notifications\ConsultationBooked;
use App\Notifications\ConsultationReceived;
use App\Support\Settings\Settings;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

it('tells team members who work on every consultation about a new request', function () {
    Notification::fake();
    $staff = userWithRole(Role::Staff);
    $admin = userWithRole(Role::Admin);
    $suspended = userWithRole(Role::Staff);
    $suspended->forceFill(['suspended_at' => now()])->save();
    $analyst = userWithRole(Role::Analyst);
    $client = userWithRole(Role::Client);

    Livewire::test(RequestForm::class)->set('name', 'Amina Nakato')->set('email', 'amina@example.com')
        ->set('service', 'geology')->set('details', 'Soil sampling on a copper prospect near Kilembe.')
        ->set('date', now('Africa/Kampala')->addWeek()->toDateString())->set('time', '09:00')->call('submit')->assertHasNoErrors();

    $c = Consultation::sole();
    Notification::assertSentTo([$staff, $admin], ConsultationReceived::class, fn ($n, $channels) => $n->consultation->is($c) && $channels === ['database', 'mail']);
    Notification::assertNotSentTo([$suspended, $analyst, $client], ConsultationReceived::class);

    $mail = (new ConsultationReceived($c))->toMail($staff);
    expect($mail->subject)->toContain("#{$c->id}")->and($mail->actionUrl)->toBe(route('dashboard.consultations.show', $c));

    // Settings can turn the email off; the bell still gets it.
    app(Settings::class)->save(['notifications.consultation_received' => false]);
    expect((new ConsultationReceived($c))->via($staff))->toBe(['database']);
});

it('emails the client when a consultation is booked and when the time moves, not on other changes', function () {
    Notification::fake();
    $client = userWithRole(Role::Client);
    $c = Consultation::create(['user_id' => $client->id, 'name' => 'Amina', 'email' => 'a@example.com', 'service' => 'geology', 'details' => 'Sampling at Kilembe', 'source' => 'test']);
    $page = Livewire::actingAs(userWithRole(Role::Staff))->test(ConsultationRecord::class, ['consultation' => $c]);

    $page->set('form.status', 'qualified')->call('save');
    Notification::assertNothingSent();

    $page->set('form.status', 'booked')->set('form.booked_for', '2027-01-10T10:00')->call('save')->assertHasNoErrors();
    Notification::assertSentTo($client, ConsultationBooked::class, fn ($n, $channels) => ! $n->moved && $channels === ['database', 'mail']);
    $mail = (new ConsultationBooked($c->fresh()))->toMail($client);
    expect(implode(' ', $mail->introLines))->toContain('10 Jan 2027, 10:00 EAT');

    $page->set('form.notes', 'Bring the core logs')->call('save');
    Notification::assertSentToTimes($client, ConsultationBooked::class, 1);

    $page->set('form.booked_for', '2027-01-11T09:30')->call('save');
    Notification::assertSentTo($client, ConsultationBooked::class, fn ($n) => $n->moved);
    Notification::assertSentToTimes($client, ConsultationBooked::class, 2);
});

it('emails a guest at the address they gave, without a dashboard link', function () {
    Notification::fake();
    $c = Consultation::create(['name' => 'Okello', 'email' => 'okello@example.com', 'service' => 'geology', 'details' => 'Licence renewal help', 'source' => 'test']);

    Livewire::actingAs(userWithRole(Role::Staff))->test(ConsultationRecord::class, ['consultation' => $c])
        ->set('form.status', 'booked')->set('form.booked_for', '2027-01-10T10:00')->call('save')->assertHasNoErrors();

    Notification::assertSentTo(new AnonymousNotifiable, ConsultationBooked::class, function ($n, $channels, $notifiable) {
        return $notifiable->routes['mail'] === ['okello@example.com' => 'Okello'] && $channels === ['mail'];
    });
    expect((new ConsultationBooked($c->fresh()))->toMail(new AnonymousNotifiable)->actionUrl)->toBeNull();
});
