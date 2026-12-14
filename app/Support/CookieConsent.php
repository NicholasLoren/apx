<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Reads the visitor's cookie choices (D-17). The browser writes the cookie
 * (resources/js/consent.js); it is excluded from encryption so it can.
 *
 * Value: JSON {"v":1,"analytics":false,"marketing":false,"at":"2026-12-14T…"}.
 * A missing, unreadable or out-of-date cookie means "not asked yet".
 *
 * In Blade, gate any optional script on the server …
 *
 *     @if (app(CookieConsent::class)->allows('analytics')) … @endif
 * … and also as a template that the browser activates the moment consent is given:
 *     <script type="text/plain" data-consent="analytics">…</script>
 */
class CookieConsent
{
    public function __construct(private Request $request) {}

    /** @return array{v: int, at: string}&array<string, bool>|null */
    public function choices(): ?array
    {
        $raw = $this->request->cookie(config('privacy.consent.cookie'));
        $data = is_string($raw) ? json_decode($raw, true) : null;

        if (! is_array($data) || ($data['v'] ?? null) !== config('privacy.consent.version')) {
            return null;
        }

        return $data;
    }

    public function given(): bool
    {
        return $this->choices() !== null;
    }

    public function allows(string $category): bool
    {
        return array_key_exists($category, config('privacy.consent.categories'))
            && ($this->choices()[$category] ?? false) === true;
    }
}
