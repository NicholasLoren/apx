<?php

namespace App\Support\Content;

use Illuminate\Support\Str;

/**
 * Renders CMS page text (FR-122). Pages are written in Markdown (GitHub
 * flavour: tables, lists, links). Raw HTML is escaped and unsafe links
 * (javascript:, data:) are dropped, so an editor can never add a script.
 *
 * Placeholders in braces put live values into the text, so the legal notices
 * follow the settings: {privacy.consultations_months}, {contact.privacy} …
 * A line holding only {cookie-settings} becomes the button that reopens the
 * cookie banner.
 */
final class Markdown
{
    /** Placeholder => current value. @return array<string, string> */
    public static function placeholders(): array
    {
        return [
            'contact.privacy' => 'privacy@apxtract.com',
            'privacy.consultations_months' => (string) config('privacy.consultations_months'),
            'privacy.audit_network_days' => (string) config('privacy.audit_network_days'),
            'privacy.unverified_account_days' => (string) config('privacy.unverified_account_days'),
            'privacy.trash_days' => (string) config('privacy.trash_days'),
            'session.cookie' => (string) config('session.cookie'),
            'session.minutes' => (string) config('session.lifetime'),
            'consent.cookie' => (string) config('privacy.consent.cookie'),
            'consent.months' => (string) round(config('privacy.consent.days') / 30),
        ];
    }

    public static function render(string $markdown): string
    {
        $values = self::placeholders();
        $markdown = preg_replace_callback('/\{([a-z]+\.[a-z_]+)\}/', fn ($m) => $values[$m[1]] ?? $m[0], $markdown);

        $html = Str::markdown($markdown, ['html_input' => 'escape', 'allow_unsafe_links' => false]);

        // Headings get ids from their text, so sections can be linked (/privacy#your-rights).
        $used = [];
        $html = preg_replace_callback('/<(h[23])>(.*?)<\/\1>/s', function ($m) use (&$used) {
            $id = Str::slug(html_entity_decode(strip_tags($m[2]))) ?: 'section';
            $used[$id] = ($used[$id] ?? 0) + 1;
            $id .= $used[$id] > 1 ? '-'.$used[$id] : '';

            return "<{$m[1]} id=\"{$id}\">{$m[2]}</{$m[1]}>";
        }, $html);

        // Tables scroll sideways on a phone instead of widening the page (NFR-01).
        $html = str_replace(['<table>', '</table>'], ['<div class="apx-table-scroll"><table>', '</table></div>'], $html);

        return str_replace('<p>{cookie-settings}</p>', view('components.apx.cookie-settings-button')->render(), $html);
    }
}
