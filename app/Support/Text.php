<?php

namespace App\Support;

use Illuminate\Support\Str;

class Text
{
    /** Lowercase, no accents, single spaces. "São  Paulo" -> "sao paulo". */
    public static function normalize(?string $value): string
    {
        $value = Str::lower(Str::ascii((string) $value));

        return trim(preg_replace('/[^a-z0-9]+/', ' ', $value));
    }
}
