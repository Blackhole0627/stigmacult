<?php

namespace App\Livewire\Concerns;

use App\Models\Location;
use App\Models\Profile;
use App\Models\Setting;
use App\Models\TaxonomyDimension;
use App\Models\TaxonomyTerm;
use App\Support\Text;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Renderless;

/**
 * Shared by the signup wizard and the profile editor:
 * cities (base + N service cities) and master base selections.
 */
trait EditsProfileData
{
    public ?string $baseLocationId = null;

    /** @var list<string> */
    public array $serviceLocationIds = [];

    /** id => label, so chosen cities show their name without another query */
    public array $locationLabels = [];

    /** selection key (see selectionKey()) => list of term ids */
    public array $selections = [];

    /**
     * Typeahead for cities. Only existing, active places in open markets.
     * Called from Alpine: $wire.searchCities('lis')
     */
    #[Renderless]
    public function searchCities(string $query): array
    {
        $normalized = Text::normalize($query);
        if (mb_strlen($normalized) < 2) {
            return [];
        }

        return Location::query()
            ->cities()
            ->available()
            ->where(fn ($q) => $q->where('name_normalized', 'like', $normalized.'%')
                ->orWhere('name_normalized', 'like', '% '.$normalized.'%'))
            ->orderByRaw('CASE WHEN name_normalized LIKE ? THEN 0 ELSE 1 END', [$normalized.'%'])
            ->orderByDesc('population')
            ->orderBy('name_normalized')
            ->with('parent.parent')
            ->limit(12)
            ->get()
            ->map(fn (Location $l) => ['id' => $l->id, 'label' => $l->fullLabel()])
            ->all();
    }

    public function setBaseLocation(string $id, string $label): void
    {
        $this->baseLocationId = $id;
        $this->locationLabels[$id] = $label;
        $this->serviceLocationIds = array_values(array_diff($this->serviceLocationIds, [$id]));
    }

    public function addServiceLocation(string $id, string $label): void
    {
        if ($id === $this->baseLocationId || in_array($id, $this->serviceLocationIds, true)) {
            return;
        }
        if (count($this->serviceLocationIds) >= $this->maxServiceCities()) {
            $this->addError('serviceLocationIds', __('You can add up to :n service cities.', ['n' => $this->maxServiceCities()]));

            return;
        }
        $this->serviceLocationIds[] = $id;
        $this->locationLabels[$id] = $label;
    }

    public function removeServiceLocation(string $id): void
    {
        $this->serviceLocationIds = array_values(array_diff($this->serviceLocationIds, [$id]));
    }

    public function maxServiceCities(): int
    {
        return Setting::maxServiceCities();
    }

    protected function validateLocations(): void
    {
        $this->resetErrorBag(['baseLocationId', 'serviceLocationIds']);
        $max = $this->maxServiceCities();

        if (! $this->baseLocationId || ! Location::query()->cities()->available()->whereKey($this->baseLocationId)->exists()) {
            throw ValidationException::withMessages(['baseLocationId' => __('Choose your base city from the list.')]);
        }

        $ids = array_values(array_unique(array_diff($this->serviceLocationIds, [$this->baseLocationId])));
        if (count($ids) > $max) {
            throw ValidationException::withMessages(['serviceLocationIds' => __('You can add up to :n service cities.', ['n' => $max])]);
        }
        if ($ids && Location::query()->cities()->available()->whereKey($ids)->count() !== count($ids)) {
            throw ValidationException::withMessages(['serviceLocationIds' => __('Choose the cities from the list.')]);
        }
        $this->serviceLocationIds = $ids;
    }

    protected function saveLocations(Profile $profile): void
    {
        $this->validateLocations();
        $profile->forceFill(['base_location_id' => $this->baseLocationId])->save();
        $profile->serviceAreas()->sync(collect($this->serviceLocationIds)->mapWithKeys(fn ($id, $i) => [$id => ['sort_order' => $i]])->all());
    }

    protected function loadLocations(Profile $profile): void
    {
        $profile->loadMissing(['baseLocation.parent.parent', 'serviceAreas.parent.parent']);
        $this->baseLocationId = $profile->base_location_id;
        $this->serviceLocationIds = $profile->serviceAreas->pluck('id')->all();
        foreach (array_filter([$profile->baseLocation, ...$profile->serviceAreas]) as $l) {
            $this->locationLabels[$l->id] = $l->fullLabel();
        }
    }

    /* ---------------- master base selections ---------------- */

    /**
     * Dimensions a profile fills in its form, in the master base order: the main
     * type first, then the second type of a combined profile, then the global ones.
     *
     * @param  list<string>  $types  main type first
     * @return Collection<int, TaxonomyDimension>
     */
    protected function formDimensions(array $types): Collection
    {
        return TaxonomyDimension::query()
            ->whereIn('entity', [...$types, 'global'])
            ->where('is_active', true)
            ->whereNotIn('key', config('stigmacult.form_hidden_dimensions'))
            ->whereHas('terms', fn ($q) => $q->selectable())
            ->get()
            ->sortBy(fn (TaxonomyDimension $dimension) => [
                $dimension->entity === 'global' ? 99 : array_search($dimension->entity, $types, true),
                $dimension->sort_order,
            ])
            ->values();
    }

    /**
     * Key of a dimension in $selections. Dimensions of the main type and the global
     * ones use their plain key ("styles"); those of the second type of a combined
     * profile are prefixed ("body_piercer__specialties"), because both types have
     * dimensions with the same key.
     */
    public function selectionKey(TaxonomyDimension $dimension, string $mainType): string
    {
        return in_array($dimension->entity, [$mainType, 'global'], true)
            ? $dimension->key
            : $dimension->entity.'__'.$dimension->key;
    }

    protected function validateSelection(TaxonomyDimension $dimension, string $mainType, bool $required = false): array
    {
        $key = $this->selectionKey($dimension, $mainType);
        $ids = array_values(array_unique(array_filter((array) ($this->selections[$key] ?? []))));
        $field = 'selections.'.$key;

        if ($required && ! $ids) {
            throw ValidationException::withMessages([$field => __('Choose at least one option.')]);
        }
        if ($dimension->max_selections && count($ids) > $dimension->max_selections) {
            throw ValidationException::withMessages([$field => __('Choose up to :n options.', ['n' => $dimension->max_selections])]);
        }
        $valid = TaxonomyTerm::query()->where('dimension_id', $dimension->id)->selectable()->whereIn('id', $ids)->count();
        if ($valid !== count($ids)) {
            throw ValidationException::withMessages([$field => __('Some options are no longer available. Please review.')]);
        }

        return $ids;
    }

    protected function loadSelections(Profile $profile): void
    {
        $this->initSelectionKeys($this->formDimensions($profile->types())
            ->map(fn (TaxonomyDimension $dimension) => $this->selectionKey($dimension, $profile->type))->all());

        $profile->loadMissing('terms.dimension');
        foreach ($profile->terms as $term) {
            $this->selections[$this->selectionKey($term->dimension, $profile->type)][] = $term->id;
        }
    }

    /**
     * Starts each dimension as an empty list. Without the key, Livewire binds a
     * group of checkboxes as one boolean and ticking one ticks them all.
     *
     * @param  array<int, string>  $keys
     */
    protected function initSelectionKeys(array $keys): void
    {
        foreach ($keys as $key) {
            $this->selections[$key] ??= [];
        }
    }
}
