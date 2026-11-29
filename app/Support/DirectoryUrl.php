<?php

namespace App\Support;

use App\Models\Location;
use App\Models\TaxonomyTerm;
use Illuminate\Support\Collection;

/**
 * Directory URLs, readable and translated:
 *
 *   /pt-br/tatuadores
 *   /pt-br/tatuadores/brasil/sao-paulo/sao-paulo
 *   /pt-pt/tatuadores/portugal/lisboa/lisboa/fine-line
 *   /pt-pt/tatuadores/portugal/lisboa?f=blackwork,cover-up&q=ana
 *
 * The place path follows the geography (country / region / city). One main style
 * (or piercing / studio service) can be the last segment; every other filter goes
 * in ?f= so only clean pages are offered to Google.
 */
class DirectoryUrl
{
    public static function typeFromPlural(string $segment, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();
        foreach (config('stigmacult.profile_types') as $type => $info) {
            if (($info['plural'][$locale] ?? null) === $segment) {
                return $type;
            }
        }

        return null;
    }

    public static function plural(string $type, ?string $locale = null): string
    {
        return config("stigmacult.profile_types.{$type}.plural.".($locale ?? app()->getLocale()));
    }

    /** Route pattern matching every plural segment of every language. */
    public static function pluralPattern(): string
    {
        return collect(config('stigmacult.profile_types'))
            ->flatMap(fn (array $info) => array_values($info['plural']))
            ->unique()
            ->map(fn (string $segment) => preg_quote($segment, '/'))
            ->implode('|');
    }

    /**
     * Resolves "brasil/sao-paulo/sao-paulo/fine-line" into a place and a term.
     * Null when the path does not exist (the page is a 404).
     *
     * @return array{location: ?Location, term: ?TaxonomyTerm}|null
     */
    public static function parsePath(?string $path, string $type, ?string $locale = null): ?array
    {
        $segments = array_values(array_filter(explode('/', (string) $path), fn ($s) => $s !== ''));
        $location = null;
        $term = null;

        foreach ($segments as $i => $segment) {
            $next = Location::query()
                ->where('parent_id', $location?->id)
                ->where('slug', $segment)
                ->where('is_active', true)
                ->first();

            if ($next) {
                $location = $next;

                continue;
            }

            // Only the last segment can be a term, and only a main one of this profile type.
            if ($i !== count($segments) - 1) {
                return null;
            }
            $term = TaxonomyTerm::findBySlug($segment, $locale);
            if (! $term || ! self::isPathTerm($term, $type)) {
                return null;
            }
        }

        return ['location' => $location, 'term' => $term];
    }

    /** A term can be part of the path when it belongs to the main dimension and is indexable. */
    public static function isPathTerm(TaxonomyTerm $term, string $type): bool
    {
        $term->loadMissing('dimension');

        return $term->is_indexable
            && $term->is_filterable
            && $term->status === 'active'
            && $term->dimension?->entity === $type
            && $term->dimension?->key === config("stigmacult.signup_dimension.{$type}");
    }

    /**
     * @param  Collection<int, TaxonomyTerm>|array<int, TaxonomyTerm>  $terms
     */
    public static function make(string $type, ?Location $location = null, Collection|array $terms = [], string $name = '', ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $terms = collect($terms)->values();

        $pathTerm = $terms->count() === 1 && self::isPathTerm($terms->first(), $type) ? $terms->first() : null;
        $queryTerms = $pathTerm ? collect() : $terms;

        $segments = [config("stigmacult.locales.{$locale}.url"), self::plural($type, $locale)];
        foreach ($location ? $location->lineage() : [] as $place) {
            $segments[] = $place->slug;
        }
        if ($pathTerm) {
            $segments[] = $pathTerm->slugFor($locale);
        }

        $query = array_filter([
            'f' => $queryTerms->map(fn (TaxonomyTerm $term) => $term->slugFor($locale))->implode(','),
            'q' => trim($name),
        ]);

        return url(implode('/', $segments)).($query ? '?'.http_build_query($query) : '');
    }

    /** True when the page is a clean landing page Google should index. */
    public static function isIndexable(string $type, Collection|array $terms, string $name): bool
    {
        $terms = collect($terms);

        return trim($name) === '' && ($terms->isEmpty() || ($terms->count() === 1 && self::isPathTerm($terms->first(), $type)));
    }
}
