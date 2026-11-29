<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Profile;
use App\Models\TaxonomyDimension;
use App\Models\TaxonomyTerm;
use App\Services\DirectorySearch;
use App\Support\Seo;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class HomeController
{
    public function __invoke(): View
    {
        // Newest public profiles. Order is by publication date only, never by plan or payment.
        $latest = Profile::query()
            ->publiclyVisible()
            ->with([
                'baseLocation.parent.parent',
                'featuredWork.images',
                'terms' => fn ($query) => $query->publiclyVisible()->orderBy('sort_order'),
                'terms.dimension',
            ])
            ->latest('published_at')
            ->limit(8)
            ->get();

        return view('home', [
            'latest' => $latest,
            'categories' => collect(array_keys(config('stigmacult.profile_types')))
                ->mapWithKeys(fn (string $type) => [$type => $this->mainFamilies($type)]),
            'countries' => Location::query()->where('type', 'country')->available()->get()
                ->sortBy(fn (Location $country) => $country->label())->values(),
            'popular' => DirectorySearch::popularCities('tattoo_artist', null, 10),
            'seo' => Seo::make(
                title: __('Tattoo artists, body piercers and studios'),
                description: __('Find tattoo artists, body piercers and studios in Brazil and Portugal by style, technique and city.'),
            )->alternatesFor(fn (string $url) => url('/'.$url))
                ->jsonLd([
                    '@context' => 'https://schema.org',
                    '@type' => 'WebSite',
                    'name' => 'STIGMACULT',
                    'url' => url('/'),
                ]),
        ]);
    }

    /**
     * First-level options of the main dimension of a profile type (style families,
     * piercing zones, studio services).
     *
     * @return Collection<int, array{term: TaxonomyTerm}>
     */
    private function mainFamilies(string $type): Collection
    {
        $dimension = TaxonomyDimension::for($type, config("stigmacult.signup_dimension.{$type}"));
        if (! $dimension) {
            return collect();
        }

        return TaxonomyTerm::filterTree($dimension)
            ->filter(fn (array $node) => $node['term']->is_indexable)
            ->map(fn (array $node) => ['term' => $node['term']])
            ->values();
    }
}
