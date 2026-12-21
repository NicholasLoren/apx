<?php

namespace App\Support\Settings;

/**
 * Typefaces the site can use. All are self-hosted: each has its own small CSS
 * entry (resources/css/fonts/*.css), and a page loads only the ones chosen.
 */
class Fonts
{
    /** key => [label, kind, CSS font-family stack, Vite entry or null for system fonts] */
    public const ALL = [
        'archivo' => ['Archivo (default)', 'sans', "'Archivo Variable', 'Archivo Fallback', 'Helvetica Neue', Arial, sans-serif", 'resources/css/fonts/archivo.css'],
        'inter' => ['Inter', 'sans', "'Inter Variable', 'Helvetica Neue', Arial, sans-serif", 'resources/css/fonts/inter.css'],
        'plex-sans' => ['IBM Plex Sans', 'sans', "'IBM Plex Sans', 'Helvetica Neue', Arial, sans-serif", 'resources/css/fonts/plex-sans.css'],
        'source-sans' => ['Source Sans 3', 'sans', "'Source Sans 3 Variable', 'Helvetica Neue', Arial, sans-serif", 'resources/css/fonts/source-sans.css'],
        'lora' => ['Lora (serif)', 'sans', "'Lora Variable', Georgia, 'Times New Roman', serif", 'resources/css/fonts/lora.css'],
        'system' => ['The device\'s own font (nothing to download)', 'sans', "system-ui, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif", null],
        'plex-mono' => ['IBM Plex Mono (default)', 'mono', "'IBM Plex Mono', ui-monospace, SFMono-Regular, monospace", 'resources/css/fonts/plex-mono.css'],
        'jetbrains-mono' => ['JetBrains Mono', 'mono', "'JetBrains Mono Variable', ui-monospace, SFMono-Regular, monospace", 'resources/css/fonts/jetbrains-mono.css'],
        'system-mono' => ['The device\'s own monospace font', 'mono', 'ui-monospace, SFMono-Regular, Menlo, Consolas, monospace', null],
    ];

    /** @return array<string, string> */
    public static function options(string $kind): array
    {
        return collect(self::ALL)->filter(fn ($f) => $f[1] === $kind)->map(fn ($f) => $f[0])->all();
    }

    public static function stack(string $key): string
    {
        return self::ALL[$key][2] ?? self::ALL['archivo'][2];
    }

    /** @return list<string> Vite entries for the chosen fonts */
    public static function entries(string ...$keys): array
    {
        return array_values(array_unique(array_filter(array_map(fn ($k) => self::ALL[$k][3] ?? null, $keys))));
    }

    /** @return list<string> every font entry, for vite.config.js */
    public static function allEntries(): array
    {
        return array_values(array_filter(array_column(self::ALL, 3)));
    }
}
