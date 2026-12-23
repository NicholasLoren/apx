<?php

namespace App\Support\Strings;

/**
 * Text shown by the scripts in resources/js (NFR-09). The scripts call
 * t('Are you sure?'); the layout passes these strings, translated, as
 * window.apxText. StringsTest fails if a script uses one not listed here.
 */
class ScriptText
{
    #[Translatable]
    public const ALL = [
        'Are you sure?',
        'Confirm',
        'The upload failed. Check your connection and try again.',
        'Whole numbers only: no decimals here.',
        'The number already has a decimal point.',
        'Too many links at once. Wait a minute and try again.',
        'The photo could not be fetched. Try again, or download it and upload it.',
        'The photo could not be fetched. Check your connection and try again.',
    ];

    /** @return array<string, string> English => the reader's language */
    public static function translated(): array
    {
        return collect(self::ALL)->mapWithKeys(fn (string $text) => [$text => __($text)])->all();
    }
}
