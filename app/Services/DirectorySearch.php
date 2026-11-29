<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Profile;
use App\Models\TaxonomyDimension;
use App\Models\TaxonomyTerm;
use App\Models\Work;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Directory search: profile type + place + master base filters + name.
 *
 * Rules from the spreadsheet: OR inside one dimension, AND between dimensions.
 * A family includes everything below it. Only public profiles are listed and
 * the order never depends on plan or payment (completeness, then newest).
 */
class DirectorySearch
{
    /**
     * @param  list<string>  $termIds
     */
    public function __construct(
        public string $type,
        public ?Location $location = null,
        public array $termIds = [],
        public string $name = '',
    ) {}

    public function query(): Builder
    {
        $query = Profile::query()
            ->publiclyVisible()
            ->where('type', $this->type);

        if ($this->location) {
            $query->where(fn (Builder $query) => $query
                ->whereHas('baseLocation', fn (Builder $query) => self::within($query, $this->location))
                ->orWhereHas('serviceAreas', fn (Builder $query) => self::within($query, $this->location)));
        }

        foreach ($this->matchingIdsByDimension() as $ids) {
            $query->whereHas('terms', fn (Builder $query) => $query->whereIn('taxonomy_terms.id', $ids));
        }

        if (trim($this->name) !== '') {
            $query->where('name', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], trim($this->name)).'%');
        }

        return $query;
    }

    /**
     * Results in the public order, with what the cards need.
     *
     * @return Collection<int, Profile>
     */
    public function results(int $limit): Collection
    {
        return $this->query()
            ->with([
                'baseLocation.parent.parent',
                'featuredWork.images',
                'terms' => fn ($query) => $query->publiclyVisible()->orderBy('sort_order'),
                'terms.dimension',
            ])
            ->orderByDesc('completeness')
            ->orderByDesc('published_at')
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    public function count(): int
    {
        return $this->query()->count();
    }

    /**
     * Selected terms expanded (family -> sub-items, sub-item -> ticked family), grouped by dimension.
     *
     * @return array<int, list<string>>
     */
    public function matchingIdsByDimension(): array
    {
        if (! $this->termIds) {
            return [];
        }

        $selected = TaxonomyTerm::query()->filterable()->whereIn('id', $this->termIds)->get();
        $groups = [];
        foreach ($selected->groupBy('dimension_id') as $dimensionId => $terms) {
            $dimensionTerms = TaxonomyTerm::query()->where('dimension_id', $dimensionId)->active()->get();
            $groups[$dimensionId] = $terms->flatMap(fn (TaxonomyTerm $term) => $term->matchingIds($dimensionTerms))->unique()->values()->all();
        }

        return $groups;
    }

    /** Places inside $place: the place itself, or anything below it in the same branch. */
    public static function within(Builder $query, Location $place): void
    {
        match (true) {
            $place->type === 'country' => $query->where('locations.country_code', $place->country_code),
            in_array($place->type, Location::CITY_TYPES, true) => $query->where('locations.id', $place->id),
            default => $query->where(fn (Builder $query) => $query->where('locations.id', $place->id)->orWhere('locations.parent_id', $place->id)),
        };
    }

    /**
     * Dimensions offered as filters for a profile type, in the master base order.
     *
     * @return Collection<int, TaxonomyDimension>
     */
    public static function filterDimensions(string $type): Collection
    {
        return TaxonomyDimension::query()
            ->whereIn('entity', [$type, 'global'])
            ->where('is_active', true)
            ->whereNotIn('key', config('stigmacult.form_hidden_dimensions'))
            ->whereHas('terms', fn ($query) => $query->filterable())
            ->orderByRaw("CASE WHEN entity = 'global' THEN 1 ELSE 0 END")
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * Places with public profiles of a type, with how many, for the "popular places" links.
     *
     * @return Collection<int, Location>
     */
    public static function popularCities(string $type, ?Location $within = null, int $limit = 12): Collection
    {
        $counts = Profile::query()->publiclyVisible()->where('type', $type)
            ->when($within, fn (Builder $query) => $query->whereHas('baseLocation', fn (Builder $query) => self::within($query, $within)))
            ->selectRaw('base_location_id, count(*) as total')
            ->groupBy('base_location_id')
            ->orderByDesc('total')
            ->limit($limit)
            ->pluck('total', 'base_location_id');

        return Location::query()->whereIn('id', $counts->keys())->with('parent.parent')->get()
            ->each(fn (Location $city) => $city->setAttribute('profiles_count', (int) $counts[$city->id]))
            ->sortByDesc('profiles_count')
            ->values();
    }

    /** Public portfolio pieces shown on the search cards. */
    public static function featuredWorkConstraint(Builder $query): void
    {
        $query->where('kind', 'portfolio')->whereIn('status', Work::PUBLIC_STATUSES['portfolio'])->whereHas('images');
    }
}
