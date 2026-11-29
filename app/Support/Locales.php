<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\Request;

class Locales
{
    /** URL prefix -> locale code, enabled languages only. e.g. ['pt-br' => 'pt_BR'] */
    public static function enabledByUrl(): array
    {
        $out = [];
        foreach (Setting::enabledLocales() as $code) {
            $out[config("stigmacult.locales.{$code}.url")] = $code;
        }

        return $out;
    }

    public static function url(?string $locale = null): string
    {
        return config('stigmacult.locales.'.($locale ?? app()->getLocale()).'.url', 'pt-br');
    }

    public static function fromUrl(string $prefix): ?string
    {
        return self::enabledByUrl()[strtolower($prefix)] ?? null;
    }

    /** Best enabled locale for a request: session, user, browser language, then pt_BR. */
    public static function preferred(?Request $request = null): string
    {
        $request ??= request();
        $enabled = Setting::enabledLocales();

        foreach ([session('locale'), $request->user()?->locale] as $candidate) {
            if ($candidate && in_array($candidate, $enabled, true)) {
                return $candidate;
            }
        }

        foreach ($request->getLanguages() as $lang) {      // e.g. pt_PT, pt, en_US
            $lang = str_replace('-', '_', $lang);
            if (in_array($lang, $enabled, true)) {
                return $lang;
            }
            $short = strtolower(substr($lang, 0, 2));
            if ($short === 'pt') {
                return in_array('pt_BR', $enabled, true) ? 'pt_BR' : $enabled[0];
            }
            if (in_array($short, $enabled, true)) {
                return $short;
            }
        }

        return in_array('pt_BR', $enabled, true) ? 'pt_BR' : ($enabled[0] ?? 'pt_BR');
    }
}
