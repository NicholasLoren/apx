<?php

namespace App\Support\Settings;

use libphonenumber\PhoneNumberUtil;
use Locale;

/** Countries with their dialling codes, from libphonenumber; names in English. */
class Countries
{
    private static ?array $all = null;

    /** @return array<string, array{name: string, dial: int}> ISO code => details, by name */
    public static function all(): array
    {
        if (self::$all === null) {
            $util = PhoneNumberUtil::getInstance();
            $list = [];
            foreach ($util->getSupportedRegions() as $code) {
                $list[$code] = ['name' => Locale::getDisplayRegion('-'.$code, 'en') ?: $code, 'dial' => $util->getCountryCodeForRegion($code)];
            }
            uasort($list, fn ($a, $b) => strcmp($a['name'], $b['name']));
            self::$all = $list;
        }

        return self::$all;
    }

    /** @return array<string, string> ISO code => "Uganda (+256)" */
    public static function options(): array
    {
        return array_map(fn ($c) => $c['name'].' (+'.$c['dial'].')', self::all());
    }
}
