<?php

namespace App\Models;

use App\Models\Concerns\TranslatesWithFallback;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Terms, privacy policy and legal information. The client writes them in the
 * admin; a page is public only once it has text in some language.
 */
class LegalPage extends Model
{
    use HasFactory, TranslatesWithFallback;

    protected $guarded = ['id'];

    public array $translatable = ['title', 'body'];

    /** Documents a professional accepts with the signup checkbox, in the order of its sentence. */
    public const SIGNUP_KEYS = ['membership', 'terms', 'authorship'];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('legal_pages.published'));
        static::deleted(fn () => Cache::forget('legal_pages.published'));
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order');
    }

    public function hasContent(): bool
    {
        return collect($this->getTranslations('body'))->contains(fn ($html) => filled(trim(strip_tags((string) $html))));
    }

    /**
     * Pages with text, for the footer and the signup links (cached, cleared on save).
     * The cache holds plain column values: Laravel does not unserialize models from the cache.
     *
     * @return Collection<int, self>
     */
    public static function published(): Collection
    {
        $rows = Cache::rememberForever('legal_pages.published', fn () => static::query()->ordered()->get()
            ->filter->hasContent()
            ->map->getAttributes()
            ->values()
            ->all());

        return static::hydrate($rows);
    }

    public static function publishedByKey(string $key): ?self
    {
        return static::published()->firstWhere('key', $key);
    }

    /**
     * Version of each signup document as it stands now (its last update), stored with the acceptance.
     *
     * @return array<string, string>
     */
    public static function signupVersions(): array
    {
        return static::published()
            ->whereIn('key', self::SIGNUP_KEYS)
            ->mapWithKeys(fn (self $page) => [$page->key => $page->updated_at->toIso8601String()])
            ->all();
    }

    public function url(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return route('legal', ['locale' => config("stigmacult.locales.{$locale}.url"), 'page' => $this->slug]);
    }
}
