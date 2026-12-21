<?php

namespace App\Support;

use App\Support\Settings\Fonts;
use Illuminate\Support\Facades\Vite;

/**
 * Branding from Settings → Branding, turned into what a page needs: the CSS
 * variables for the action colour and typefaces, the font files to load and
 * the site icons. Values are checked when saved (hex colours, known fonts).
 */
class Brand
{
    /** CSS for :root, or '' when everything is at its default. */
    public static function css(): string
    {
        $vars = [];
        $hex = fn ($v, $d) => is_string($v) && preg_match('/^#[0-9a-f]{6}$/i', $v) ? strtolower($v) : $d; // checked on save too
        [$light, $dark] = [$hex(setting('branding.accent'), '#337ab7'), $hex(setting('branding.accent_dark'), '#2563eb')];
        if ($light !== '#337ab7' || $dark !== '#2563eb') {
            $vars['--apx-cta'] = "light-dark($light, $dark)";
            $vars['--apx-cta-hover'] = __('color-mix(in oklab, var(--apx-cta) 82%, black)');
            $vars['--apx-cta-ink'] = 'light-dark('.self::ink($light).', '.self::ink($dark).')';
        }
        foreach (['body' => 'font_body', 'heading' => 'font_heading', 'mono' => 'font_mono'] as $role => $key) {
            $vars["--apx-font-$role"] = Fonts::stack(setting("branding.$key"));
        }

        return ':root{'.collect($vars)->map(fn ($v, $k) => "$k:$v")->implode(';').'}';
    }

    /** @return list<string> Vite entries for the typefaces in use */
    public static function fontEntries(): array
    {
        return Fonts::entries(setting('branding.font_body'), setting('branding.font_heading'), setting('branding.font_mono'));
    }

    /**
     * The Latin .woff2 files of the chosen body and heading fonts, to preload
     * (T-04): text then renders in its own font at first paint instead of
     * swapping in later and shifting the layout. The monospace font (figures)
     * and other scripts (latin-ext, cyrillic…) still load on demand.
     *
     * @return list<string>
     */
    public static function fontPreloads(): array
    {
        if (Vite::isRunningHot()) {
            return [];
        }
        static $manifest;
        $manifest ??= json_decode((string) @file_get_contents(public_path('build/manifest.json')), true) ?: [];

        $urls = [];
        foreach (Fonts::entries(setting('branding.font_body'), setting('branding.font_heading')) as $entry) {
            foreach ($manifest[$entry]['assets'] ?? [] as $file) {
                if (preg_match('/-latin-(?!ext)[\w-]*\.woff2$/', $file)) {
                    $urls[] = asset('build/'.$file);
                }
            }
        }

        return $urls;
    }

    /** White or black, whichever reads better on the colour (WCAG contrast). */
    public static function ink(string $hex): string
    {
        return self::contrast($hex, '#ffffff') >= self::contrast($hex, '#000000') ? '#ffffff' : '#000000';
    }

    public static function contrast(string $a, string $b): float
    {
        [$la, $lb] = [self::luminance($a), self::luminance($b)];

        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    private static function luminance(string $hex): float
    {
        $c = array_map(function ($v) {
            $v = hexdec($v) / 255;

            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));

        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }
}
