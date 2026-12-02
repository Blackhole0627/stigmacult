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
 *
 * Studios are also found by what their artists do ("herança dinâmica", EST_HER_01..04):
 * tattoo and piercing filters match a studio when one of its confirmed, public
 * professionals has them, and all filters of one professional type must be met by
 * the same professional. Languages count the studio's own and its professionals'.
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
            ->ofType($this->type);

        if ($this->location) {
            $query->where(fn (Builder $query) => $query
                ->whereHas('baseLocation', fn (Builder $query) => self::within($query, $this->location))
                ->orWhereHas('serviceAreas', fn (Builder $query) => self::within($query, $this->location)));
        }

        $groups = $this->matchingIdsByDimension();
        $entities = TaxonomyDimension::query()->whereIn('id', array_keys($groups))->pluck('entity', 'id');
        $inherited = [];

        foreach ($groups as $dimensionId => $ids) {
            $entity = $entities[$dimensionId] ?? null;
            $hasTerms = fn (Builder $query) => $query->whereHas('terms', fn (Builder $query) => $query->whereIn('taxonomy_terms.id', $ids));

            if ($this->type === 'studio' && in_array($entity, Profile::PROFESSIONAL_TYPES, true)) {
                $inherited[$entity][] = $hasTerms;
            } elseif ($this->type === 'studio' && $entity === 'global') {
                $query->where(fn (Builder $query) => $hasTerms($query)
                    ->orWhereHas('professionals', fn (Builder $query) => $hasTerms($query->publiclyVisible())));
            } else {
                $hasTerms($query);
            }
        }

        foreach ($inherited as $entity => $constraints) {
            $query->whereHas('professionals', function (Builder $query) use ($entity, $constraints) {
                $query->publiclyVisible()->ofType($entity);
                foreach ($constraints as $constraint) {
                    $constraint($query);
                }
            });
        }

        if (trim($this->name) !== '') {
            $query->where('name', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], trim($this->name)).'%');
        }

        return $query;
    }

    /**
     * Results in the public order, with what the cards need: with a place searched, profiles
     * based there come before those that only serve it; then the most complete profiles,
     * then the most recently published. Payment never changes the order.
     *
     * @return Collection<int, Profile>
     */
    public function results(int $limit): Collection
    {
        return $this->query()
            ->when($this->location, function (Builder $query) {
                $basedHere = Location::query()->select('locations.id');
                self::within($basedHere, $this->location);
                $query->orderByRaw('case when profiles.base_location_id in ('.$basedHere->toSql().') then 0 else 1 end', $basedHere->getBindings());
            })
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

        $selected = TaxonomyTerm::query()->filterable()->whereIn('id', $this->termIds)
            ->when($this->type === 'studio', fn (Builder $query) => $query->whereNotIn('code', config('stigmacult.studio_inherited_excluded_terms')))
            ->get();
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
     * Studios get, right after their services, the dimensions they inherit from
     * their artists (config stigmacult.studio_inherited_dimensions).
     *
     * @return Collection<int, TaxonomyDimension>
     */
    public static function filterDimensions(string $type): Collection
    {
        $inherited = $type === 'studio' ? config('stigmacult.studio_inherited_dimensions') : [];

        return TaxonomyDimension::query()
            ->where(function (Builder $query) use ($type, $inherited) {
                $query->whereIn('entity', [$type, 'global']);
                foreach ($inherited as $entity => $keys) {
                    $query->orWhere(fn (Builder $query) => $query->where('entity', $entity)->whereIn('key', $keys));
                }
            })
            ->where('is_active', true)
            ->whereNotIn('key', config('stigmacult.form_hidden_dimensions'))
            ->whereHas('terms', fn ($query) => $query->filterable())
            ->get()
            ->sortBy(function (TaxonomyDimension $dimension) use ($type, $inherited) {
                $group = match (true) {
                    $dimension->entity === 'global' => 9,
                    $dimension->entity !== $type => 2 + array_search($dimension->entity, array_keys($inherited), true),
                    $dimension->key === config("stigmacult.signup_dimension.{$type}") => 0,
                    default => 5,
                };
                $position = $dimension->entity === $type ? 0 : (int) array_search($dimension->key, $inherited[$dimension->entity] ?? [], true);

                return [$group, $position, $dimension->sort_order];
            })
            ->values();
    }

    /**
     * Places with public profiles of a type, with how many, for the "popular places" links.
     *
     * @return Collection<int, Location>
     */
    public static function popularCities(string $type, ?Location $within = null, int $limit = 12): Collection
    {
        $counts = Profile::query()->publiclyVisible()->ofType($type)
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
