<?php

use App\Models\Consultation;
use App\Models\User;
use App\Support\Auditor;

it('records the signed-in actor, subject and meta', function () {
    $user = User::factory()->create();
    $consultation = Consultation::create(['name' => 'A', 'email' => 'a@example.com', 'service' => 'geology', 'details' => 'x']);
    $this->actingAs($user);

    $log = app(Auditor::class)->record('consultation.assigned', $consultation, ['to' => 5]);

    expect($log->fresh())
        ->actor_id->toBe($user->id)
        ->action->toBe('consultation.assigned')
        ->meta->toBe(['to' => 5])
        ->and($log->subject->is($consultation))->toBeTrue();
});

it('records system actions with no actor', function () {
    $log = app(Auditor::class)->record('prices.refreshed');

    expect($log->actor_id)->toBeNull()
        ->and($log->subject_type)->toBeNull()
        ->and($log->meta)->toBeNull();
});

it('accepts an explicit actor', function () {
    $admin = User::factory()->create();

    expect(app(Auditor::class)->record('role.granted', actor: $admin)->actor_id)->toBe($admin->id);
});

it('refuses to change an audit row', function () {
    app(Auditor::class)->record('listing.published')->update(['action' => 'listing.rejected']);
})->throws(LogicException::class);

it('refuses to delete an audit row', function () {
    app(Auditor::class)->record('listing.published')->delete();
})->throws(LogicException::class);
