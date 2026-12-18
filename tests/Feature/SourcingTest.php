<?php

use App\Enums\Role;
use App\Livewire\Dashboard\SourcingBriefRecord;
use App\Livewire\Dashboard\SourcingBriefs;
use App\Models\ServiceOrder;
use App\Models\SourcingBrief;
use App\Notifications\SourcingBriefUpdated;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

test('staff write a brief, shortlist live profiles and share it; the client accepts one and hires them', function () {
    Notification::fake();
    $staff = userWithRole(Role::Staff);
    $client = userWithRole(Role::Client);
    $a = liveProfile(null, ['name' => 'Grace Nakato']);
    $b = liveProfile(null, ['name' => 'Peter Okello']);

    Livewire::actingAs($staff)->test(SourcingBriefs::class)
        ->set('clientEmail', $client->email)->set('title', 'Resource geologist for a gold estimate')
        ->set('brief', 'JORC-style estimate for a small gold deposit in Busia, drilling data ready, start in March.')
        ->call('create')->assertRedirect();
    $brief = SourcingBrief::sole();

    // Not visible to the client until shared.
    Livewire::actingAs($client)->test(SourcingBriefRecord::class, ['brief' => $brief])->assertForbidden();

    $rec = Livewire::actingAs($staff)->test(SourcingBriefRecord::class, ['brief' => $brief])
        ->call('share')->assertHasErrors('brief')
        ->set('find', 'Grace')->assertSee('Grace Nakato')->set('note', 'Led two gold estimates in the east.')->call('add', $a->id)
        ->set('find', 'Peter')->call('add', $b->id)->call('share')->assertHasNoErrors();
    Notification::assertSentTo($client, SourcingBriefUpdated::class);

    $c = Livewire::actingAs($client)->test(SourcingBriefRecord::class, ['brief' => $brief])->assertSee('Led two gold estimates')
        ->call('decide', $brief->candidates()->where('profile_id', $b->id)->value('id'), false)->assertHasErrors()
        ->set('comment.'.$brief->candidates()->where('profile_id', $b->id)->value('id'), 'No gold experience shown.')
        ->call('decide', $brief->candidates()->where('profile_id', $b->id)->value('id'), false)->assertHasNoErrors()
        ->call('decide', $brief->candidates()->where('profile_id', $a->id)->value('id'), true)
        ->call('hire', $brief->candidates()->where('profile_id', $a->id)->value('id'))->assertRedirect();

    $order = ServiceOrder::sole();
    expect($order->type)->toBe('expert-hire')->and($order->assignee_id)->toBe($a->user_id)->and($order->client_id)->toBe($client->id)
        ->and($brief->candidates()->where('profile_id', $a->id)->value('service_order_id'))->toBe($order->id);
});

test('other people cannot see a shortlist, and it is never public', function () {
    $staff = userWithRole(Role::Staff);
    $client = userWithRole(Role::Client);
    $brief = app(App\Support\Work\SourcingBriefs::class)->create($staff, $client->email, 'A mining lawyer', 'Help with a joint venture agreement for a tin licence.');
    $brief->update(['shared_at' => now(), 'status' => 'shared']);

    Livewire::actingAs(userWithRole(Role::Client))->test(SourcingBriefRecord::class, ['brief' => $brief])->assertForbidden();
    Livewire::actingAs(userWithRole(Role::Client))->test(SourcingBriefs::class)->assertForbidden();
    $this->actingAs($client)->get(route('dashboard.sourcing'))->assertOk()->assertSee('A mining lawyer');
});
