<?php

use App\Enums\Role;
use App\Livewire\Account\TextMessages as AccountTexts;
use App\Livewire\Dashboard\Settings;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\TextMessage;
use App\Notifications\ListingDecided;
use App\Support\PersonalData;
use App\Support\Settings\Settings as Store;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

// FR-130: email and text messages set up by an admin, without touching .env.

beforeEach(fn () => seedRoles());

/** Africa's Talking's sandbox; $GLOBALS['atAnswer'] sets how it answers the next message. */
function fakeAfricasTalking(int $code = 101, string $status = 'Success'): void
{
    $GLOBALS['atAnswer'] = [$code, $status];
    Http::fake([
        'api.sandbox.africastalking.com/version1/messaging' => fn () => Http::response(['SMSMessageData' => [
            'Message' => 'Sent to 1/1 Total Cost: UGX 30.0000',
            'Recipients' => [['statusCode' => $GLOBALS['atAnswer'][0], 'number' => '+256772123456', 'status' => $GLOBALS['atAnswer'][1], 'cost' => 'UGX 30.0000', 'messageId' => 'ATXid_1']],
        ]]),
        'api.sandbox.africastalking.com/version1/user*' => Http::response(['UserData' => ['balance' => 'UGX 970.0000']]),
    ]);
}

function smsReady(array $messages = ['listing_decided']): void
{
    app(Store::class)->save(['sms.enabled' => true, 'sms.username' => 'sandbox', 'sms.api_key' => 'atsk_secret_key', 'sms.messages' => $messages]);
}

it('keeps passwords and keys encrypted, never sends them to the browser, and keeps them when the field is left empty', function () {
    $admin = userWithRole(Role::Admin);
    $page = Livewire::actingAs($admin)->test(Settings::class, ['group' => 'mail'])
        ->set('values.driver', 'smtp')->set('values.host', 'smtp.example.com')->set('values.port', '465')->set('values.scheme', 'smtps')
        ->set('values.username', 'apx')->set('values.password', 'hunter2-very-secret')->set('values.from_address', 'no-reply@example.com')
        ->call('save')->assertHasNoErrors()
        ->assertSet('values.password', '')->assertDontSee('hunter2-very-secret')->assertSee('Saved, encrypted.');

    $stored = Setting::where('key', 'mail.password')->value('value');
    expect($stored)->not->toContain('hunter2')->and(Crypt::decryptString($stored))->toBe('hunter2-very-secret')
        ->and(setting('mail.password'))->toBe('hunter2-very-secret')
        ->and(json_encode(AuditLog::where('action', 'settings.updated')->sole()->meta))->not->toContain('hunter2');

    // The mail server applies at once.
    expect(config('mail.default'))->toBe('smtp')->and(config('mail.mailers.smtp.host'))->toBe('smtp.example.com')
        ->and(config('mail.mailers.smtp.port'))->toBe(465)->and(config('mail.mailers.smtp.scheme'))->toBe('smtps')
        ->and(config('mail.mailers.smtp.password'))->toBe('hunter2-very-secret')->and(config('mail.from.address'))->toBe('no-reply@example.com');

    // Saving again with the field empty keeps it; Remove takes it away.
    $page->set('values.username', 'apx2')->call('save');
    expect(setting('mail.password'))->toBe('hunter2-very-secret');
    $page->call('forgetSecret', 'password');
    expect(setting('mail.password'))->toBeNull()->and(config('mail.mailers.smtp.password'))->toBeNull();

    // A secret saved under another app key reads as not set, instead of failing.
    Setting::where('key', 'mail.password')->update(['value' => json_encode('not-encrypted')]);
    app(Store::class)->forget();
    expect(setting('mail.password'))->toBeNull();
});

it('asks for a server and a from address before using SMTP, and sends a test email', function () {
    $admin = userWithRole(Role::Admin);
    Livewire::actingAs($admin)->test(Settings::class, ['group' => 'mail'])
        ->set('values.driver', 'smtp')->call('save')->assertHasErrors(['values.host', 'values.from_address']);

    // "The server's own settings" leaves config alone (the tests use the array mailer).
    expect(config('mail.default'))->toBe('array');
    Livewire::actingAs($admin)->test(Settings::class, ['group' => 'mail'])
        ->set('testTo', 'ops@example.com')->call('sendTestEmail')
        ->assertSet('testResult.ok', true)->assertSee('Sent to ops@example.com');
    $sent = app('mail.manager')->mailer('array')->getSymfonyTransport()->messages();
    expect($sent)->toHaveCount(1)->and($sent[0]->getOriginalMessage()->getTo()[0]->getAddress())->toBe('ops@example.com');

    Livewire::actingAs($admin)->test(Settings::class, ['group' => 'mail'])
        ->set('testTo', 'someone@apxtract.test')->call('sendTestEmail')->assertSet('testResult.ok', false);

    // Only people who may change communications send tests.
    $viewer = userWithRole(Role::Client);
    $viewer->givePermissionTo('settings.view');
    Livewire::actingAs($viewer)->test(Settings::class, ['group' => 'mail'])->call('sendTestEmail')->assertForbidden();
    Livewire::actingAs($viewer)->test(Settings::class, ['group' => 'sms'])->call('sendTestText')->assertForbidden();
});

it('sends a test text through Africa\'s Talking and shows the cost and balance', function () {
    fakeAfricasTalking();
    $admin = userWithRole(Role::Admin);
    Livewire::actingAs($admin)->test(Settings::class, ['group' => 'sms'])
        ->set('values.enabled', true)->call('save')->assertHasErrors('values.enabled');

    smsReady();
    Livewire::actingAs($admin)->test(Settings::class, ['group' => 'sms'])
        ->set('testTo', '+256772123456')->call('sendTestText')
        ->assertSet('testResult.ok', true)->assertSee('UGX 30.0000')->assertSee('UGX 970.0000')
        ->assertDontSee('atsk_secret_key');

    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/version1/messaging') && $r->hasHeader('apiKey', 'atsk_secret_key')
        && $r['username'] === 'sandbox' && $r['to'] === '+256772123456' && str_contains($r['message'], 'test message'));
    $text = TextMessage::sole();
    expect($text->status)->toBe('sent')->and($text->kind)->toBe('test')->and($text->provider_id)->toBe('ATXid_1')
        ->and($text->maskedTo())->toBe('+25677••••456');
});

it('texts an update only to people who gave a number and agreed, and records refusals', function () {
    fakeAfricasTalking();
    smsReady(['listing_decided']);
    $listing = settingsListing();
    $agreed = userWithRole(Role::Lister);
    $agreed->forceFill(['phone' => '+256772123456', 'sms_consented_at' => now()])->save();
    $numberOnly = userWithRole(Role::Lister);
    $numberOnly->forceFill(['phone' => '+256772000111'])->save();

    $agreed->notify(new ListingDecided($listing->fresh()));
    $numberOnly->notify(new ListingDecided($listing->fresh()));

    $text = TextMessage::sole();
    expect($text->user_id)->toBe($agreed->id)->and($text->status)->toBe('sent')->and($text->kind)->toBe('listing_decided')
        ->and($text->body)->toStartWith(config('app.name').': ')->and($text->body)->toContain('http')
        ->and(mb_strlen($text->body))->toBeLessThanOrEqual(306);

    // Not chosen in Settings: no text. Turned off: no text.
    smsReady(['order_updated']);
    $agreed->notify(new ListingDecided($listing->fresh()));
    app(Store::class)->save(['sms.enabled' => false, 'sms.messages' => ['listing_decided']]);
    $agreed->notify(new ListingDecided($listing->fresh()));
    expect(TextMessage::count())->toBe(1);

    // A refused number is logged as failed, with Africa's Talking's reason.
    $GLOBALS['atAnswer'] = [403, 'InvalidPhoneNumber'];
    smsReady(['listing_decided']);
    $agreed->notify(new ListingDecided($listing->fresh()));
    expect(TextMessage::latest('id')->first())->status->toBe('failed')->error->toBe('InvalidPhoneNumber');
    $this->actingAs(userWithRole(Role::Admin))->get(route('dashboard.settings.group', 'sms'))->assertOk()->assertSee('InvalidPhoneNumber');
});

it('lets people add a number and agree to texts, records it, and forgets the agreement when the number changes', function () {
    $user = userWithRole(Role::Client);
    $this->actingAs($user)->get(route('account'))->assertDontSee('Send me updates by text message');
    smsReady();
    $this->actingAs($user)->get(route('account'))->assertSee('Send me updates by text message');

    Livewire::actingAs($user)->test(AccountTexts::class)->set('agree', true)->call('save')->assertHasErrors('phone');
    Livewire::actingAs($user)->test(AccountTexts::class)->set('phone', '0772 123456')->set('agree', true)->call('save')->assertHasNoErrors();
    $user->refresh();
    expect($user->phone)->toBe('+256772123456')->and($user->textable())->toBeTrue()
        ->and(AuditLog::where('action', 'user.sms_agreed')->count())->toBe(1);

    $this->travel(1)->days();
    Livewire::actingAs($user)->test(AccountTexts::class)->set('phone', '+256772999888')->call('save');
    expect($user->fresh()->sms_consented_at->isToday())->toBeTrue()->and(AuditLog::where('action', 'user.sms_agreed')->count())->toBe(2);

    Livewire::actingAs($user)->test(AccountTexts::class)->set('agree', false)->call('save');
    expect($user->fresh()->textable())->toBeFalse()->and(AuditLog::where('action', 'user.sms_withdrawn')->count())->toBe(1);
});

it('includes texts in a person\'s data, erases them with the account, and removes old ones', function () {
    $user = userWithRole(Role::Client);
    TextMessage::create(['user_id' => $user->id, 'to' => '+256772123456', 'body' => 'Hello', 'kind' => 'test', 'status' => 'sent']);
    $old = TextMessage::create(['to' => '+256772000111', 'body' => 'Old', 'kind' => 'test', 'status' => 'sent']);
    $old->forceFill(['created_at' => now()->subDays(config('privacy.notification_days') + 1)])->save();

    expect(app(PersonalData::class)->export($user)['text_messages'])->toHaveCount(1);
    Artisan::call('apx:prune-personal-data');
    expect(TextMessage::count())->toBe(1);
    app(PersonalData::class)->erase($user);
    expect(TextMessage::count())->toBe(0);
});
