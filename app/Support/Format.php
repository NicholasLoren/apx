<?php

namespace App\Support;

use App\Models\Listing;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Str;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

/**
 * Numbers, money and dates written the way Settings → Numbers, money and dates
 * says (thousands and decimal separators, currency display, date and time
 * formats). Use these instead of number_format() and fixed date patterns.
 */
class Format
{
    private const SYMBOLS = ['USD' => '$', 'EUR' => '€', 'GBP' => '£', 'CNY' => '¥', 'INR' => '₹'];

    public static function number(int|float|string|null $value, int $decimals = 0): string
    {
        return number_format((float) $value, $decimals, setting('formats.decimal', '.'), setting('formats.thousands', ','));
    }

    /** A file size: "820 KB", "14.2 MB", "1.3 GB". */
    public static function bytes(int|float $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return self::number($bytes, $i >= 2 && $bytes < 100 ? 1 : 0).' '.$units[$i];
    }

    /** A quantity with only the decimals it needs, at most three: "12", "12.5", "0.125". */
    public static function quantity(int|float|string|null $value): string
    {
        $value = round((float) $value, 3);
        $decimals = strlen(rtrim(substr(strrchr(sprintf('%.3f', $value), '.'), 1), '0'));

        return self::number($value, $decimals);
    }

    /** A price from its smallest unit (cents): "$1,250", "UGX 4,500,000". Whole amounts drop ".00". */
    public static function money(int $minor, string $currency): string
    {
        $decimals = Listing::CURRENCIES[$currency] ?? 2;
        $shown = $decimals > 0 && $minor % (10 ** $decimals) ? $decimals : 0;
        $amount = self::number($minor / (10 ** $decimals), $shown);
        $symbol = setting('formats.currency_display') === 'symbol' ? (self::SYMBOLS[$currency] ?? null) : null;

        return $symbol ? $symbol.$amount : $currency.' '.$amount;
    }

    /** A date in the display timezone (Settings), in the chosen format. */
    public static function date(?DateTimeInterface $date): string
    {
        return $date ? self::local($date)->format(setting('formats.date', 'j M Y')) : '';
    }

    public static function dateTime(?DateTimeInterface $date): string
    {
        return $date ? self::local($date)->format(setting('formats.date', 'j M Y').', '.setting('formats.time', 'H:i')) : '';
    }

    /** Short name of the display timezone on a date (summer time differs): "EAT". */
    public static function zone(?DateTimeInterface $at = null): string
    {
        return $at ? self::local($at)->format('T') : now(setting('formats.timezone'))->format('T');
    }

    /** The city the display timezone is named after: "Kampala". */
    public static function city(): string
    {
        return str_replace('_', ' ', Str::afterLast((string) setting('formats.timezone'), '/'));
    }

    private static function local(DateTimeInterface $date): DateTimeInterface
    {
        return CarbonImmutable::instance($date)->setTimezone(setting('formats.timezone', 'Africa/Kampala'));
    }

    /** A stored phone number (+256772123456) written for reading: "+256 772 123456". */
    public static function phone(?string $e164): string
    {
        if (! $e164) {
            return '';
        }
        try {
            $util = PhoneNumberUtil::getInstance();

            return $util->format($util->parse($e164), PhoneNumberFormat::INTERNATIONAL);
        } catch (NumberParseException) {
            return $e164;
        }
    }

    /** Separators for number inputs in the browser. */
    public static function separators(): array
    {
        return ['thousands' => (string) setting('formats.thousands', ','), 'decimal' => (string) setting('formats.decimal', '.')];
    }
}
