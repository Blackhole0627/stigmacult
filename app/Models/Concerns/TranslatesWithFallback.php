<?php

namespace App\Models\Concerns;

use Spatie\Translatable\HasTranslations;

/**
 * Translations with a sensible fallback chain: the other Portuguese
 * variant first, then English, then whatever exists.
 */
trait TranslatesWithFallback
{
    use HasTranslations;

    public function label(?string $locale = null, string $attribute = 'name'): string
    {
        $locale ??= app()->getLocale();
        $values = $this->getTranslations($attribute);

        $chain = match ($locale) {
            'pt_BR' => ['pt_BR', 'pt_PT', 'en'],
            'pt_PT' => ['pt_PT', 'pt_BR', 'en'],
            default => [$locale, 'en', 'pt_PT', 'pt_BR'],
        };

        foreach ($chain as $candidate) {
            if (filled($values[$candidate] ?? null)) {
                return $values[$candidate];
            }
        }

        return (string) (reset($values) ?: '');
    }
}
