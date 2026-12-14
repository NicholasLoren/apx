<?php

use App\Support\CookieConsent;
use Illuminate\Http\Request;

function consentCookie(array $choices, ?int $version = null): string
{
    return json_encode($choices + ['v' => $version ?? config('privacy.consent.version'), 'analytics' => false, 'marketing' => false, 'at' => now()->toIso8601String()]);
}

function consentFor(?string $cookie): CookieConsent
{
    $request = Request::create('/', cookies: $cookie === null ? [] : ['apx_consent' => $cookie]);

    return new CookieConsent($request);
}

it('shows the banner to a visitor who has not chosen', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Cookies on APXTRACT')
        ->assertSee('Reject optional')
        ->assertSee('Accept all')
        ->assertDontSee('aria-labelledby="cookie-banner-title" style="display: none"', false);
});

it('renders the banner hidden once a current choice exists', function () {
    $html = $this->withUnencryptedCookie('apx_consent', consentCookie([]))->get('/')->getContent();

    expect($html)->toMatch('/x-ref="panel" x-show="open"\s+style="display: none"/');
});

it('asks again when the consent version changes', function () {
    $html = $this->withUnencryptedCookie('apx_consent', consentCookie([], version: 0))->get('/')->getContent();

    expect($html)->not->toMatch('/x-ref="panel" x-show="open"\s+style="display: none"/');
});

it('treats optional categories as off until allowed', function () {
    expect(consentFor(null)->allows('analytics'))->toBeFalse()
        ->and(consentFor(null)->given())->toBeFalse()
        ->and(consentFor(consentCookie([]))->allows('analytics'))->toBeFalse()
        ->and(consentFor(consentCookie(['analytics' => true]))->allows('analytics'))->toBeTrue()
        ->and(consentFor(consentCookie(['analytics' => true]))->allows('marketing'))->toBeFalse()
        ->and(consentFor(consentCookie(['made_up' => true]))->allows('made_up'))->toBeFalse()
        ->and(consentFor('not json')->given())->toBeFalse()
        ->and(consentFor(consentCookie(['analytics' => 'yes']))->allows('analytics'))->toBeFalse();
});

it('starts every optional category unticked and offers settings in the footer', function () {
    $html = $this->get('/')->getContent();

    expect($html)
        ->toContain('id="consent-necessary"')
        ->toMatch('/id="consent-analytics"(?![^>]*\bchecked\b)[^>]*>/')
        ->toContain("\$dispatch('apx-cookie-settings')");
});

it('lists the consent cookie and optional categories on the cookies page', function () {
    $this->get('/cookies')->assertSee('apx_consent')->assertSee('Optional cookies')->assertSee('Change cookie settings');
});
