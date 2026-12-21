<?php

namespace App\Support;

use App\Support\Settings\Fonts;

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
