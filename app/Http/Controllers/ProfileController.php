<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use App\Models\TaxonomyDimension;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProfileController
{
    public function show(Request $request, string $locale, string $type, string $slug): View|RedirectResponse
    {
        $code = app()->getLocale();
        $profileType = $this->typeFromSegment($type, $code);
        abort_unless($profileType, 404);

        $profile = Profile::query()
            ->where('type', $profileType)
            ->where('slug', $slug)
            ->with(['baseLocation.parent.parent', 'serviceAreas.parent.parent', 'terms.dimension', 'terms.parent'])
            ->firstOrFail();

        $visible = $profile->isPubliclyVisible();
        $canPreview = $request->user() && ($request->user()->id === $profile->user_id || $request->user()->is_admin);

        // Non-public profiles do not exist for visitors (and for Google).
        abort_unless($visible || $canPreview, 404);

        $groups = $this->termGroups($profile);
        $city = $profile->baseLocation?->fullLabel();

        $mainTerms = collect($groups[0]['terms'] ?? [])->take(4)->implode(', ');
        $description = Str::limit(
            implode(' · ', array_filter([$profile->typeLabel(), $city, $mainTerms])).'. '
            .($profile->headline ?: Str::limit((string) $profile->bio, 120)),
            158
        );

        $seo = Seo::make(
            title: $profile->name.' · '.$profile->typeLabel().($profile->baseLocation ? ' '.__('in').' '.$profile->baseLocation->label() : ''),
            description: $description,
            canonical: $profile->publicUrl(),
        )->alternatesFor(fn (string $url, string $loc) => $profile->publicUrl($loc))
            ->image($profile->avatarUrl())
            ->jsonLd($this->jsonLd($profile, $groups));

        if (! $visible) {
            $seo->noindex();
        }

        $works = $profile->works()->publiclyListed()->with(['images', 'terms'])->get();
        $seo->image($profile->avatarUrl() ?? $works->first()?->images->first()?->url());
        // Linked profiles. For a studio's team cards, their styles and specialties come
        // straight from each professional's own profile, so nothing is typed twice.
        $links = ($profile->isStudio() ? $profile->professionals() : $profile->studios())
            ->publiclyVisible()
            ->with(['baseLocation', 'terms' => fn ($query) => $query->publiclyVisible()->orderBy('sort_order'), 'terms.dimension'])
            ->orderBy('name')
            ->get();

        return view('profiles.show', [
            'profile' => $profile,
            'groups' => $groups,
            'visible' => $visible,
            'seo' => $seo,
            'portfolio' => $works->where('kind', 'portfolio')->values(),
            'projects' => $works->where('kind', 'project')->values(),
            'space' => $works->where('kind', 'space')->values(),
            'links' => $links,
        ]);
    }

    private function typeFromSegment(string $segment, string $locale): ?string
    {
        foreach (config('stigmacult.profile_types') as $type => $info) {
            if (($info['segment'][$locale] ?? null) === $segment) {
                return $type;
            }
        }

        return null;
    }

    /**
     * Selected items grouped by dimension, only public ones, in the master base order.
     * A combined profile lists its main type first and names the role on the other
     * type's groups (both types have "Especialidades", for example).
     *
     * @return list<array{dimension: string, key: string, terms: list<string>}>
     */
    private function termGroups(Profile $profile): array
    {
        $terms = $profile->terms->filter(fn ($t) => $t->status === 'active' && $t->is_public)->sortBy('sort_order');
        $types = $profile->types();
        $dimensions = TaxonomyDimension::query()->whereIn('id', $terms->pluck('dimension_id'))->get()
            ->sortBy(fn (TaxonomyDimension $dimension) => [
                $dimension->entity === 'global' ? 99 : (int) array_search($dimension->entity, $types, true),
                $dimension->sort_order,
            ]);

        $groups = [];
        foreach ($dimensions as $dimension) {
            if (in_array($dimension->key, ['galleries', 'roles', 'association_states', 'inheritance'], true)) {
                continue;
            }
            $secondRole = $profile->isCombined() && $dimension->entity === $profile->secondary_type;
            $groups[] = [
                'dimension' => $dimension->label().($secondRole ? ' · '.__('profile_type.'.$dimension->entity) : ''),
                'key' => $dimension->key,
                'terms' => $terms->where('dimension_id', $dimension->id)->map(fn ($t) => $t->label())->values()->all(),
            ];
        }

        return $groups;
    }

    private function jsonLd(Profile $profile, array $groups): array
    {
        $place = $profile->baseLocation;
        $address = $place ? array_filter([
            '@type' => 'PostalAddress',
            'addressLocality' => $place->label(),
            'addressRegion' => $place->parent && $place->parent->type !== 'country' ? $place->parent->label() : null,
            'addressCountry' => $place->country_code,
            'streetAddress' => $profile->publicAddressLines()[0] ?? null,
            'postalCode' => $profile->publicAddressLines() ? $profile->postal_code : null,
        ]) : null;

        $sameAs = array_values(array_filter([
            $profile->instagram ? 'https://instagram.com/'.ltrim($profile->instagram, '@') : null,
            $profile->website,
        ]));

        $base = [
            '@context' => 'https://schema.org',
            'name' => $profile->name,
            'url' => $profile->publicUrl(),
            'description' => $profile->headline ?: Str::limit((string) $profile->bio, 200),
            'image' => $profile->avatarUrl(),
            'sameAs' => $sameAs ?: null,
            'knowsAbout' => collect($groups)->pluck('terms')->flatten()->take(15)->values()->all() ?: null,
        ];

        $data = $profile->type === 'studio'
            ? $base + ['@type' => 'TattooParlor', 'address' => $address, 'telephone' => $profile->phone]
            : $base + ['@type' => 'Person', 'jobTitle' => $profile->typeLabel(), 'address' => $address];

        return array_filter($data, fn ($v) => $v !== null);
    }
}
