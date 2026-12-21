<?php

namespace App\Support\Strings;

use Illuminate\Support\Facades\File;
use ReflectionClass;

/**
 * The interface text (NFR-09). Every string shown to people is written in
 * English inside __('…'), in views and in code. With no translation file,
 * __() returns the English. A new language is one file, lang/{locale}.json,
 * mapping each English string to its translation: `php artisan apx:strings`
 * lists them, and `--pseudo` writes a fake language that accents every
 * string, so anything still hard-coded stands out on screen.
 */
final class Catalogue
{
    /** Where strings are looked for. */
    public const PATHS = ['app', 'resources/views'];

    /** The fake language for spotting text that is not translatable yet (not committed). */
    public const PSEUDO = 'en_XA';

    /** @return list<string> every distinct string passed to __() or trans(), sorted */
    public static function keys(): array
    {
        $keys = [];
        foreach (self::PATHS as $path) {
            foreach (File::allFiles(base_path($path)) as $file) {
                if (! str_ends_with($file->getFilename(), '.php')) {
                    continue;
                }
                preg_match_all("/(?<![\\w>:])(?:__|trans)\\(\\s*'((?:[^'\\\\]|\\\\.)*)'/", $file->getContents(), $m);
                foreach ($m[1] as $key) {
                    $keys[stripcslashes(str_replace("\\'", "'", $key))] = true;
                }
            }
        }
        foreach (self::constantLabels() as $label) {
            $keys[$label] = true;
        }
        $keys = array_keys($keys);
        sort($keys);

        return $keys;
    }

    /** @return list<string> the labels in class constants marked #[Translatable] */
    public static function constantLabels(): array
    {
        $labels = [];
        foreach (File::allFiles(app_path()) as $file) {
            $src = $file->getContents();
            if (! str_contains($src, '#[Translatable]') || ! preg_match('/^namespace ([\w\\\\]+);/m', $src, $ns)
                || ! preg_match('/^(?:final |abstract |readonly )*(?:class|enum|interface|trait) (\w+)/m', $src, $name)) {
                continue;
            }
            foreach ((new ReflectionClass($ns[1].'\\'.$name[1]))->getReflectionConstants() as $constant) {
                if ($constant->getAttributes(Translatable::class)) {
                    $value = $constant->getValue();
                    array_walk_recursive($value, function ($v) use (&$labels) {
                        if (is_string($v) && ! preg_match('/^[a-z]+(:[a-z-]+)?$/', $v)) { // not identifiers such as 'text' or 'list:services'
                            $labels[] = $v;
                        }
                    });
                }
            }
        }

        return array_values(array_unique($labels));
    }

    /** "Choose a :thing" → "[Çĥöößé á :thing]": letters accented, placeholders kept, brackets show truncation. */
    public static function pseudo(string $text): string
    {
        static $map = null;
        $map ??= array_combine(str_split('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ'),
            mb_str_split('áƀçðéƒĝĥíĵķļɱñöþǫŕšŧúṽŵẋýžÁƁÇÐÉƑĜĤÍĴĶĻṀÑÖÞǪŔŠŦÚṼŴẊÝŽ'));
        $parts = preg_split('/(:[a-z_][a-z0-9_]*)/i', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        $out = '';
        foreach ($parts as $i => $part) {
            $out .= $i % 2 ? $part : strtr($part, $map);
        }

        return '['.$out.']';
    }
}
