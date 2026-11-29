<?php

namespace App\Livewire;

use App\Models\Location;
use App\Models\TaxonomyTerm;
use App\Services\DirectorySearch;
use App\Support\DirectoryUrl;
use App\Support\Seo;
use App\Support\Text;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;

/**
 * Public directory: /pt-br/tatuadores/brasil/sao-paulo/sao-paulo/fine-line?f=...&q=...
 *
 * Filters update the results in place and the browser address follows,
 * so every state can be shared and reloaded. Clean pages (place + at most
 * one main style) are indexable landing pages for SEO.
 */
#[Layout('layouts::app')]
class Directory extends Component
{
    #[Locked]
    public string $type;

    public ?string $locationId = null;

    /** @var list<string> */
    public array $termIds = [];

    public string $q = '';

    public int $limit;

    public function mount(string $locale, string $directory, ?string $path = null): void
    {
        $type = DirectoryUrl::typeFromPlural($directory);
        abort_unless($type, 404);
        $this->type = $type;
        $this->limit = (int) config('stigmacult.search_per_page');

        $parsed = DirectoryUrl::parsePath($path, $type);
        abort_if($parsed === null, 404);

        $this->locationId = $parsed['location']?->id;
        $this->termIds = array_filter([$parsed['term']?->id]);

        foreach (array_filter(explode(',', (string) request()->query('f'))) as $slug) {
            $term = TaxonomyTerm::findBySlug(trim($slug));
            if ($term && $term->is_filterable && ! in_array($term->id, $this->termIds, true)) {
                $this->termIds[] = $term->id;
            }
        }
        $this->q = mb_substr(trim((string) request()->query('q')), 0, 80);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['q', 'termIds', 'locationId'], true) || str_starts_with($property, 'termIds')) {
            $this->limit = (int) config('stigmacult.search_per_page');
            $this->termIds = array_values(array_unique(array_filter($this->termIds)));
            $this->syncAddress();
        }
    }

    public function setLocation(string $id): void
    {
        $this->locationId = Location::query()->whereKey($id)->where('is_active', true)->value('id');
        $this->limit = (int) config('stigmacult.search_per_page');
        $this->syncAddress();
    }

    public function clearLocation(): void
    {
        $this->locationId = null;
        $this->syncAddress();
    }

    public function removeTerm(string $id): void
    {
        $this->termIds = array_values(array_diff($this->termIds, [$id]));
        $this->syncAddress();
    }

    public function clearFilters(): void
    {
        $this->termIds = [];
        $this->q = '';
        $this->syncAddress();
    }

    public function loadMore(): void
    {
        $this->limit += (int) config('stigmacult.search_per_page');
    }

    /**
     * Typeahead over countries, regions and cities in open markets.
     *
     * @return list<array{id: string, label: string, hint: string}>
     */
    #[Renderless]
    public function searchPlaces(string $query): array
    {
        $normalized = Text::normalize($query);
        if (mb_strlen($normalized) < 2) {
            return [];
        }

        $country = $this->location()?->country_code;

        return Location::query()
            ->available()
            ->when($country, fn ($q) => $q->where('country_code', $country))
            ->where(fn ($q) => $q->where('name_normalized', 'like', $normalized.'%')
                ->orWhere('name_normalized', 'like', '% '.$normalized.'%'))
            ->orderByRaw('CASE WHEN name_normalized LIKE ? THEN 0 ELSE 1 END', [$normalized.'%'])
            ->orderBy('depth')
            ->orderByDesc('population')
            ->with('parent.parent')
            ->limit(10)
            ->get()
            ->map(fn (Location $place) => [
                'id' => $place->id,
                'label' => $place->fullLabel(),
                'hint' => __('place_type.'.$place->type),
            ])
            ->all();
    }

    private function syncAddress(): void
    {
        $this->dispatch('directory-address', url: $this->currentUrl());
    }

    private function location(): ?Location
    {
        return $this->locationId ? Location::query()->with('parent.parent')->find($this->locationId) : null;
    }

    /** @return Collection<int, TaxonomyTerm> */
    private function selectedTerms(): Collection
    {
        if (! $this->termIds) {
            return collect();
        }
        $terms = TaxonomyTerm::query()->whereIn('id', $this->termIds)->with('dimension')->get()->keyBy('id');

        return collect($this->termIds)->map(fn ($id) => $terms->get($id))->filter()->values();
    }

    private function currentUrl(): string
    {
        return DirectoryUrl::make($this->type, $this->location(), $this->selectedTerms(), $this->q);
    }

    public function render()
    {
        $location = $this->location();
        $terms = $this->selectedTerms();
        $search = new DirectorySearch($this->type, $location, $terms->pluck('id')->all(), $this->q);
        $total = $search->count();
        $results = $search->results($this->limit);

        $dimensions = DirectorySearch::filterDimensions($this->type)->map(fn ($dimension) => [
            'dimension' => $dimension,
            // On the studio search, the filters that come from the studio's artists say whose they are.
            'role' => $dimension->entity !== $this->type && $dimension->entity !== 'global' ? __('From the studio\'s :type', ['type' => mb_strtolower(__('profile_type_plural.'.$dimension->entity))]) : null,
            'tree' => $this->type === 'studio' && $dimension->entity !== 'studio'
                ? TaxonomyTerm::filterTree($dimension)->reject(fn (array $node) => in_array($node['term']->code, config('stigmacult.studio_inherited_excluded_terms'), true))->values()
                : TaxonomyTerm::filterTree($dimension),
        ]);

        $heading = $this->heading($location, $terms);
        $seo = $this->seo($heading, $location, $terms, $total);

        return view('livewire.directory', [
            'location' => $location,
            'terms' => $terms,
            'results' => $results,
            'total' => $total,
            'dimensions' => $dimensions,
            'heading' => $heading,
            'popular' => $location && in_array($location->type, Location::CITY_TYPES, true) ? collect() : DirectorySearch::popularCities($this->type, $location),
            'countries' => Location::query()->where('type', 'country')->available()->get()->sortBy(fn (Location $country) => $country->label())->values(),
            'counts' => collect(config('stigmacult.profile_types'))->keys()
                ->mapWithKeys(fn ($type) => [$type => (new DirectorySearch($type, $location))->count()]),
        ])->layoutData(['seo' => $seo]);
    }

    /** "Tatuadores em Lisboa", "Fine Line · Tatuadores em Lisboa" */
    private function heading(?Location $location, Collection $terms): string
    {
        $plural = __('profile_type_plural.'.$this->type);
        $place = $location ? ' '.__('in').' '.$location->label() : '';
        $mainTerm = $terms->count() === 1 ? $terms->first()->label().' · ' : '';

        return $mainTerm.$plural.$place;
    }

    private function seo(string $heading, ?Location $location, Collection $terms, int $total): Seo
    {
        $place = $location ? $location->fullLabel() : __('Brazil and Portugal');
        $description = __('directory_description.'.$this->type, ['count' => $total, 'place' => $place]);
        if ($terms->count() === 1) {
            $description = $terms->first()->label().'. '.$description;
        }

        $seo = Seo::make($heading, $description, DirectoryUrl::make($this->type, $location, $terms, ''))
            ->alternatesFor(fn (string $url, string $locale) => DirectoryUrl::make($this->type, $location, $terms, '', $locale));

        if ($total === 0 || ! DirectoryUrl::isIndexable($this->type, $terms, $this->q)) {
            $seo->noindex();
        }

        return $seo;
    }
}
