<?php

namespace App\Support\Content;

use App\Models\Page;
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
 *
 * A line holding only {cards}, {steps} or {checks} lays out the list right
 * after it: cards (an item reads ":icon: **Title**: text"), numbered steps
 * in the same form, or a two-column list with ticks.
 */
final class Markdown
{
    /** Placeholder => current value. @return array<string, string> */
    public static function placeholders(): array
    {
        return [
            'contact.privacy' => (string) setting('general.privacy_email'),
            // T-32: one sentence naming the data protection officer, or nothing until one is appointed.
            'contact.dpo' => filled(setting('general.dpo_name'))
                ? __('Our data protection officer is :name', ['name' => setting('general.dpo_name')])
                    .(filled(setting('general.dpo_email')) ? ' (['.setting('general.dpo_email').'](mailto:'.setting('general.dpo_email').'))' : '').'.'
                : '',
            'privacy.consultations_months' => (string) config('privacy.consultations_months'),
            'privacy.audit_network_days' => (string) config('privacy.audit_network_days'),
            'privacy.unverified_account_days' => (string) config('privacy.unverified_account_days'),
            'privacy.trash_days' => (string) config('privacy.trash_days'),
            'privacy.notification_days' => (string) config('privacy.notification_days'),
            'session.cookie' => (string) config('session.cookie'),
            'session.minutes' => (string) config('session.lifetime'),
            'consent.cookie' => (string) config('privacy.consent.cookie'),
            'consent.months' => (string) round(config('privacy.consent.days') / 30),
            // FR-42: upload limits from Settings → Uploads, so Help never goes out of date.
            'uploads.photos_max' => (string) setting('uploads.photos_max'),
            'uploads.photo_mb' => (string) setting('uploads.photo_mb'),
            'uploads.photo_min_width' => (string) setting('uploads.photo_min_width'),
            'uploads.photo_min_height' => (string) setting('uploads.photo_min_height'),
            'uploads.video_mb' => (string) setting('uploads.video_mb'),
            'uploads.document_mb' => (string) setting('uploads.document_mb'),
            'uploads.model_mb' => (string) setting('uploads.model_mb'),
            'uploads.avatar_mb' => (string) setting('uploads.avatar_mb'),
            // FR-34: how often feeds run and when prices go out of date (Settings → Prices).
            'prices.stale_hours' => (string) setting('prices.stale_hours'),
            'prices.worldbank_hours' => (string) setting('prices.worldbank_hours'),
            'prices.api_minutes' => (string) setting('prices.api_minutes'),
            // FR-85: when payouts are sent (Settings → Online payments).
            'payments.payout_days' => (string) setting('payments.payout_days'),
            'search.rebuild_hours' => (string) setting('search.rebuild_hours'),
            'news.fetch_hours' => (string) setting('news.fetch_hours'),
            'news.max_age_days' => (string) setting('news.max_age_days'),
            'exchange.voice_max_seconds' => (string) setting('exchange.voice_max_seconds'),
            'exchange.chat_refresh_seconds' => (string) setting('exchange.chat_refresh_seconds'),
            // FR-25: the official register, linked by name.
            'maps.cadastre_name' => setting('maps.cadastre_url') ? '['.setting('maps.cadastre_name').']('.setting('maps.cadastre_url').')' : (string) setting('maps.cadastre_name'),
        ];
    }

    /** Layout blocks an editor can put before a list. */
    public const BLOCKS = ['cards', 'steps', 'checks'];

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

        $html = preg_replace_callback('/<p>\{(cards|steps|checks)\}<\/p>\s*<(ul|ol)>(.*?)<\/\2>/s', fn ($m) => self::block($m[1], $m[3]), $html);

        $html = self::images($html);

        // A guide to a part that is switched off is hidden (Page::FEATURE_ARTICLES): links to it become plain text.
        if (! auth()->user()?->isTeamMember()) {
            $off = array_keys(array_filter(Page::FEATURE_ARTICLES, fn ($key) => ! setting($key)));
            if ($off) {
                $html = preg_replace('#<a href="/help/(?:'.implode('|', array_map('preg_quote', $off)).')(?:\#[^"]*)?">(.*?)</a>#s', '$1', $html);
            }
        }

        return str_replace('<p>{cookie-settings}</p>', view('components.apx.cookie-settings-button')->render(), $html);
    }

    /**
     * Screenshots and pictures (FR-03): only files on this site, so a page never
     * loads images from elsewhere. Each gets its size (no layout shift) and lazy
     * loading; one on its own line becomes a figure, captioned by its title:
     * ![Alt text](/images/help/order.webp "Caption").
     */
    private static function images(string $html): string
    {
        $html = preg_replace_callback('/<img src="([^"]*)" alt="([^"]*)"(?: title="([^"]*)")? \/>/', function ($m) {
            [, $src, $alt] = $m;
            $path = html_entity_decode($src);
            if (! str_starts_with($path, '/') || str_starts_with($path, '//') || str_contains($path, '..')) {
                return $alt; // not on this site: keep the words only
            }
            $file = public_path(ltrim(parse_url($path, PHP_URL_PATH) ?? '', '/'));
            $size = is_file($file) ? @getimagesize($file) : false;
            $dims = $size ? ' width="'.$size[0].'" height="'.$size[1].'"' : '';
            $caption = ($m[3] ?? '') !== '' ? '<figcaption>'.$m[3].'</figcaption>' : '';

            return '<img src="'.$src.'" alt="'.$alt.'"'.$dims.' loading="lazy" decoding="async">'.$caption;
        }, $html);

        // An image alone in a paragraph is a figure.
        return preg_replace('/<p>(<img [^>]+>(?:<figcaption>.*?<\/figcaption>)?)<\/p>/s', '<figure class="apx-shot">$1</figure>', $html);
    }

    /** A {cards}, {steps} or {checks} list, from the rendered <li> items. */
    private static function block(string $kind, string $items): string
    {
        preg_match_all('/<li>(.*?)<\/li>/s', $items, $found);
        $html = '';

        foreach ($found[1] as $item) {
            $item = trim(preg_replace('/<\/?p>/', ' ', $item));

            if ($kind === 'checks') {
                $html .= '<li>'.self::icon('check', 'apx-check-icon').'<span>'.$item.'</span></li>';

                continue;
            }

            $icon = preg_match('/^:([a-z0-9-]+):\s*/', $item, $m) ? $m[1] : null;
            $item = $icon ? substr($item, strlen($m[0])) : $item;
            [$title, $text] = preg_match('/^<strong>(.*?)<\/strong>\s*[:.\x{2013}\x{2014}-]?\s*(.*)$/su', $item, $m) ? [$m[1], $m[2]] : [null, $item];

            $svg = $icon ? self::icon($icon) : '';
            $html .= '<li>'.($svg !== '' ? '<span class="apx-card-icon">'.$svg.'</span>' : '')
                .'<div>'.($title !== null ? '<h3>'.$title.'</h3>' : '').($text !== '' ? '<p>'.$text.'</p>' : '').'</div></li>';
        }

        return $kind === 'steps' ? '<ol class="apx-steps">'.$html.'</ol>' : '<ul class="apx-'.$kind.'">'.$html.'</ul>';
    }

    /** A Lucide icon, or nothing when the name is not one. */
    private static function icon(string $name, string $class = 'size-5'): string
    {
        if (! is_file(base_path('vendor/mallardduck/blade-lucide-icons/resources/svg/icons/'.$name.'.svg'))) {
            return '';
        }

        return svg('lucide-'.$name, $class, ['aria-hidden' => 'true', 'focusable' => 'false'])->toHtml();
    }
}
