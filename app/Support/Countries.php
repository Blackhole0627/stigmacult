<?php

namespace App\Support;

use ResourceBundle;

/**
 * Country names in the visitor's language, from the ICU data shipped with PHP intl.
 * The launch markets come first, then every other country in alphabetical order.
 */
class Countries
{
    /** Region codes in ICU that are not countries. */
    private const NOT_COUNTRIES = ['EU', 'EZ', 'UN', 'QO', 'XA', 'XB', 'ZZ'];

    /** @var list<string> */
    private const FIRST = ['BR', 'PT'];

    /**
     * @return array<string, string> code => name
     */
    public static function options(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $bundle = ResourceBundle::create($locale, 'ICUDATA-region');
        $names = [];

        foreach ($bundle['Countries'] ?? [] as $code => $name) {
            if (preg_match('/^[A-Z]{2}$/', (string) $code) && ! in_array($code, self::NOT_COUNTRIES, true)) {
                $names[$code] = $name;
            }
        }

        $first = [];
        foreach (self::FIRST as $code) {
            if (isset($names[$code])) {
                $first[$code] = $names[$code];
                unset($names[$code]);
            }
        }
        uasort($names, fn (string $a, string $b): int => strcmp(Text::normalize($a), Text::normalize($b)));

        return $first + $names;
    }

    public static function name(string $code, string $locale = 'pt_BR'): string
    {
        return self::options($locale)[$code] ?? $code;
    }
}
