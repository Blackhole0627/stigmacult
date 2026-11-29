<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use App\Models\Setting;
use App\Models\TaxonomyTerm;
use App\Support\DirectoryUrl;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/**
 * robots.txt and sitemap.xml.
 *
 * The sitemap lists only pages with public content: profiles, and directory
 * landing pages (type + place + main style) that have at least one public profile.
 * Outside production everything is blocked, so staging never reaches Google.
 */
class SeoController
{
    public function robots(): Response
    {
        $lines = app()->isProduction()
            ? ['User-agent: *', 'Disallow: /admin', 'Disallow: /painel', 'Disallow: /livewire', 'Disallow: /lugares', 'Disallow: /*?', '', 'Sitemap: '.url('/sitemap.xml')]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        $xml = Cache::remember('sitemap.xml', now()->addHour(), fn () => $this->buildSitemap());

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    private function buildSitemap(): string
    {
        $locales = Setting::enabledLocales();
        $profiles = Profile::query()->publiclyVisible()
            ->with(['baseLocation.parent.parent', 'serviceAreas.parent.parent', 'terms'])
            ->get();

        $entries = [];
        array_push($entries, ...$this->entry(fn (string $locale) => url(config("stigmacult.locales.{$locale}.url")), $locales, now()));

        // Directory landing pages: which (type, place, term) combinations have content.
        $combos = [];
        $termCache = [];
        foreach ($profiles as $profile) {
            $places = [null];
            foreach (array_filter([$profile->baseLocation, ...$profile->serviceAreas]) as $city) {
                array_push($places, ...$city->lineage());
            }
            // A combined profile (tattoo artist and body piercer) fills the pages of both types.
            foreach ($profile->types() as $type) {
                $mainTerms = [null];
                foreach ($profile->terms as $term) {
                    foreach ($this->termWithFamilies($term, $termCache) as $candidate) {
                        if (DirectoryUrl::isPathTerm($candidate, $type)) {
                            $mainTerms[] = $candidate;
                        }
                    }
                }
                foreach ($places as $place) {
                    foreach ($mainTerms as $term) {
                        $combos[$type.'|'.($place?->id).'|'.($term?->id)] = [$type, $place, $term];
                    }
                }
            }
        }

        foreach ($combos as [$type, $place, $term]) {
            array_push($entries, ...$this->entry(fn (string $locale) => DirectoryUrl::make($type, $place, array_filter([$term]), '', $locale), $locales));
        }

        foreach ($profiles as $profile) {
            array_push($entries, ...$this->entry(fn (string $locale) => $profile->publicUrl($locale), $locales, $profile->updated_at));
        }

        return view('seo.sitemap', ['entries' => $entries])->render();
    }

    /**
     * The term and the selectable families above it (a family page lists its sub-items too).
     *
     * @param  array<string, TaxonomyTerm>  $cache
     * @return list<TaxonomyTerm>
     */
    private function termWithFamilies(TaxonomyTerm $term, array &$cache): array
    {
        $chain = [];
        $node = $term;
        while ($node) {
            $cache[$node->id] ??= $node->loadMissing('dimension');
            $chain[] = $cache[$node->id];
            $parentId = $node->parent_id;
            $node = $parentId ? ($cache[$parentId] ?? TaxonomyTerm::query()->with('dimension')->find($parentId)) : null;
        }

        return $chain;
    }

    /**
     * One URL per language, each listing the others as alternates.
     *
     * @param  callable(string): string  $urlFor
     * @param  list<string>  $locales
     * @return list<array{loc: string, lastmod: ?string, alternates: array<string, string>}>
     */
    private function entry(callable $urlFor, array $locales, $lastmod = null): array
    {
        $alternates = [];
        foreach ($locales as $locale) {
            $alternates[config("stigmacult.locales.{$locale}.hreflang")] = $urlFor($locale);
        }

        return array_map(fn (string $url) => [
            'loc' => $url,
            'lastmod' => $lastmod?->toAtomString(),
            'alternates' => $alternates,
        ], array_values($alternates));
    }
}
