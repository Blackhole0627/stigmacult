<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Support\Text;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Place typeahead for the home page search: countries, regions and cities in open markets.
 * `path` is the slug path used by the directory URLs (brasil/sao-paulo/sao-paulo).
 * `country` (BR, PT...) limits the matches to the country picked in the search box.
 */
class PlaceSearchController
{
    public function __invoke(Request $request): JsonResponse
    {
        $normalized = Text::normalize(mb_substr((string) $request->query('q'), 0, 60));
        if (mb_strlen($normalized) < 2) {
            return response()->json([]);
        }

        $country = strtoupper((string) $request->query('country'));

        $places = Location::query()
            ->available()
            ->when(preg_match('/^[A-Z]{2}$/', $country), fn ($query) => $query->where('country_code', $country))
            ->where(fn ($query) => $query->where('name_normalized', 'like', $normalized.'%')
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
                'path' => collect($place->lineage())->pluck('slug')->implode('/'),
            ]);

        return response()->json($places);
    }
}
