<?php

namespace App\Support\Strings;

/**
 * Finds interface text in a Blade view that is not wrapped in __() (NFR-09):
 * words between tags, and text attributes such as label="…" or placeholder="…".
 * Text inside {{ }}, directives, <script>, <style>, <code>, <pre>, <kbd>, <svg>
 * and comments is not looked at. Used by StringsTest to keep views translatable.
 */
final class BladeText
{
    public const TEXT_ATTRS = ['label', 'title', 'hint', 'placeholder', 'intro', 'eyebrow', 'description', 'aria-label', 'caption', 'lead', 'sub',
        'verb', 'data-confirm-label', 'alt', 'legend', 'empty', 'confirm', 'heading', 'subtitle', 'summary', 'cta', 'note', 'aria-description'];

    private const SKIP = ['script', 'style', 'code', 'pre', 'kbd', 'svg', 'textarea'];

    /** @return list<string> the untranslated text found, one entry each */
    public static function untranslated(string $src): array
    {
        $found = [];
        $skip = [];
        $text = '';
        $flush = function () use (&$text, &$found, &$skip) {
            if (! $skip && self::words(html_entity_decode($text))) {
                $found[] = trim(preg_replace('/\s+/', ' ', $text));
            }
            $text = '';
        };

        $i = 0;
        $n = strlen($src);
        while ($i < $n) {
            if (str_starts_with(substr($src, $i, 4), '{{--')) {
                $flush();
                $i = self::after($src, '--}}', $i);

                continue;
            }
            if (substr($src, $i, 3) === '{!!') {
                $flush();
                $i = self::after($src, '!!}', $i);

                continue;
            }
            if (substr($src, $i, 2) === '{{') {
                $i = self::after($src, '}}', $i); // an echo: part of the text around it, never text itself
                $text .= ' ';

                continue;
            }
            if ($src[$i] === '@' && ($i === 0 || ! preg_match('/[\w.]/', $src[$i - 1])) && preg_match('/\G@(\w+)/', $src, $m, 0, $i)) {
                $flush();
                $j = $i + strlen($m[0]);
                $k = $j;
                while ($k < $n && ($src[$k] === ' ' || $src[$k] === "\t")) {
                    $k++;
                }
                if ($k < $n && $src[$k] === '(') {
                    $j = self::balanced($src, $k);
                } elseif ($m[1] === 'php') {
                    $j = self::after($src, '@endphp', $i);
                } elseif (in_array($m[1], ['verbatim', 'script'], true)) {
                    $j = self::after($src, '@end'.$m[1], $i);
                }
                $i = $j;

                continue;
            }
            if ($src[$i] === '<' && $i + 1 < $n && (ctype_alpha($src[$i + 1]) || in_array($src[$i + 1], ['/', '!'], true) || substr($src, $i + 1, 2) === '{{')) {
                $flush();
                if (substr($src, $i, 4) === '<!--') {
                    $i = self::after($src, '-->', $i);

                    continue;
                }
                $j = self::tagEnd($src, $i);
                $tag = substr($src, $i, $j - $i);
                preg_match('/^<\/?\s*([\w:.-]+)/', $tag, $t);
                $name = strtolower($t[1] ?? '');
                $closing = str_starts_with($tag, '</');
                if (in_array($name, self::SKIP, true)) {
                    if ($closing) {
                        array_pop($skip);
                    } elseif (! str_ends_with($tag, '/>')) {
                        $skip[] = $name;
                    }
                }
                if (! $skip && ! $closing) {
                    foreach (self::plainAttributes($tag) as $attr) {
                        $found[] = $attr;
                    }
                }
                $i = $j;

                continue;
            }
            $text .= $src[$i];
            $i++;
        }
        $flush();

        return $found;
    }

    /** label="Some words" written as plain text (or with values mixed in) rather than through __(). */
    private static function plainAttributes(string $tag): array
    {
        $found = [];
        preg_match_all('/(?<=\s)([a-z][\w.-]*)="([^"]*)"/', $tag, $m, PREG_SET_ORDER);
        foreach ($m as [$whole, $attr, $value]) {
            if (! in_array($attr, self::TEXT_ATTRS, true)) {
                continue;
            }
            $outside = preg_replace('/\{\{.*?\}\}/s', ' ', $value);
            if (self::words(html_entity_decode($outside))) {
                $found[] = $whole;
            }
        }

        return $found;
    }

    private static function words(string $text): bool
    {
        return (bool) preg_match('/[A-Za-z]{2,}/', $text);
    }

    private static function after(string $src, string $needle, int $from): int
    {
        $at = strpos($src, $needle, $from + 1);

        return $at === false ? strlen($src) : $at + strlen($needle);
    }

    /** Just after the bracket that closes the one at $i, skipping quoted strings. */
    private static function balanced(string $src, int $i): int
    {
        $depth = 0;
        $quote = null;
        for ($n = strlen($src); $i < $n; $i++) {
            $c = $src[$i];
            if ($quote) {
                if ($c === '\\') {
                    $i++;
                } elseif ($c === $quote) {
                    $quote = null;
                }
            } elseif ($c === "'" || $c === '"') {
                $quote = $c;
            } elseif ($c === '(') {
                $depth++;
            } elseif ($c === ')' && --$depth === 0) {
                return $i + 1;
            }
        }

        return $n;
    }

    private static function tagEnd(string $src, int $i): int
    {
        $quote = null;
        for ($j = $i + 1, $n = strlen($src); $j < $n; $j++) {
            $c = $src[$j];
            if ($quote) {
                if ($c === $quote) {
                    $quote = null;
                }
            } elseif (substr($src, $j, 2) === '{{') {
                $j = self::after($src, '}}', $j) - 1;
            } elseif ($c === '@' && ! ctype_alnum($src[$j - 1]) && preg_match('/\G@\w+\s*\(/', $src, $m, 0, $j)) {
                $j = self::balanced($src, $j + strlen($m[0]) - 1) - 1;
            } elseif ($c === "'" || $c === '"') {
                $quote = $c;
            } elseif ($c === '>') {
                return $j + 1;
            }
        }

        return $n;
    }
}
