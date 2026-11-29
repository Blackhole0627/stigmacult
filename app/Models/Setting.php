<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Admin-editable settings. Defaults live here so a fresh install works.
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    protected $casts = ['value' => 'array'];

    public const DEFAULTS = [
        'max_service_cities' => 2,
        'enabled_locales' => null,   // null = config('stigmacult.default_enabled_locales')
    ];

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = Cache::rememberForever('settings.all', fn () => static::query()->pluck('value', 'key')->all());

        if (array_key_exists($key, $all) && $all[$key] !== null) {
            return $all[$key];
        }

        return $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function put(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('settings.all');
    }

    public static function maxServiceCities(): int
    {
        return max(0, (int) static::get('max_service_cities'));
    }

    /** @return list<string> */
    public static function enabledLocales(): array
    {
        $locales = static::get('enabled_locales') ?: config('stigmacult.default_enabled_locales');

        return array_values(array_intersect(array_keys(config('stigmacult.locales')), $locales));
    }
}
