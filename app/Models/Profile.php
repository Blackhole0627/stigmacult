<?php

namespace App\Models;

use App\Services\DirectorySearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Public profile of a tattoo artist, body piercer or studio.
 * One user account can own more than one profile (e.g. an artist who also owns a studio).
 */
class Profile extends Model
{
    use HasFactory;

    public const TYPES = ['tattoo_artist', 'body_piercer', 'studio'];

    /** Types that can be combined on one profile (an artist who also pierces). */
    public const PROFESSIONAL_TYPES = ['tattoo_artist', 'body_piercer'];

    /** Signup option for a profile that is both: main type tattoo artist, second type body piercer. */
    public const COMBINED = 'tattoo_artist_body_piercer';

    public const STATUSES = ['draft', 'published', 'suspended'];

    protected $guarded = ['id'];

    protected $casts = ['published_at' => 'datetime', 'address_public' => 'boolean'];

    protected static function booted(): void
    {
        static::creating(function (self $profile) {
            $profile->uuid ??= (string) Str::uuid();
            $profile->slug ??= static::uniqueSlug($profile->type, $profile->name);
        });
    }

    public static function uniqueSlug(string $type, string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'perfil';
        $slug = $base;
        $i = 2;
        while (static::query()->where('type', $type)->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function baseLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'base_location_id');
    }

    public function serviceAreas(): BelongsToMany
    {
        return $this->belongsToMany(Location::class, 'profile_service_areas', 'profile_id', 'location_id')
            ->withPivot('sort_order')
            ->orderByPivot('sort_order');
    }

    public function terms(): BelongsToMany
    {
        return $this->belongsToMany(TaxonomyTerm::class, 'profile_term', 'profile_id', 'term_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function works(): HasMany
    {
        return $this->hasMany(Work::class)->orderBy('sort_order');
    }

    /** First public portfolio piece, used as the picture of the search cards. */
    public function featuredWork(): HasOne
    {
        return $this->hasOne(Work::class)->ofMany(
            ['sort_order' => 'min', 'id' => 'min'],
            fn (Builder $query) => DirectorySearch::featuredWorkConstraint($query),
        );
    }

    /** Links where this profile is the professional side. */
    public function studioLinks(): HasMany
    {
        return $this->hasMany(Association::class, 'professional_id');
    }

    /** Links where this profile is the studio side. */
    public function professionalLinks(): HasMany
    {
        return $this->hasMany(Association::class, 'studio_id');
    }

    /** All links of this profile, whichever side it is on. */
    public function associations(): HasMany
    {
        return $this->isStudio() ? $this->professionalLinks() : $this->studioLinks();
    }

    /** Studios this professional works at (active links only). */
    public function studios(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'associations', 'professional_id', 'studio_id')
            ->wherePivot('status', 'active')
            ->withTimestamps();
    }

    /** Professionals working at this studio (active links only). */
    public function professionals(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'associations', 'studio_id', 'professional_id')
            ->wherePivot('status', 'active')
            ->withTimestamps();
    }

    public function isStudio(): bool
    {
        return $this->type === 'studio';
    }

    /**
     * Every role of the profile: the main type first, then the second one if any.
     *
     * @return list<string>
     */
    public function types(): array
    {
        return array_values(array_filter([$this->type, $this->secondary_type]));
    }

    public function hasType(string $type): bool
    {
        return in_array($type, $this->types(), true);
    }

    public function isCombined(): bool
    {
        return $this->secondary_type !== null;
    }

    /** The professional type this profile could add (tattoo artist <-> body piercer), or null for studios. */
    public function otherProfessionalType(): ?string
    {
        return in_array($this->type, self::PROFESSIONAL_TYPES, true)
            ? current(array_diff(self::PROFESSIONAL_TYPES, [$this->type]))
            : null;
    }

    /**
     * Turns the second role on or off. Turning it off removes the options picked
     * for that role, so the profile stops showing in its directory filters.
     */
    public function setSecondaryType(?string $type): void
    {
        $type = $type === $this->otherProfessionalType() ? $type : null;
        $previous = $this->secondary_type;
        $this->forceFill(['secondary_type' => $type])->save();

        if ($previous && $previous !== $type) {
            $dropped = $this->terms()->whereHas('dimension', fn (Builder $query) => $query->where('entity', $previous))->pluck('taxonomy_terms.id');
            $this->terms()->detach($dropped);
        }
    }

    /** Profiles listed under a type: their main type or their second one. */
    public function scopeOfType(Builder $query, string $type): void
    {
        $query->where(fn (Builder $query) => $query
            ->where($query->qualifyColumn('type'), $type)
            ->orWhere($query->qualifyColumn('secondary_type'), $type));
    }

    /** Currency for prices, from the base city's country (EUR in Portugal, BRL in Brazil). */
    public function currency(): string
    {
        return config('stigmacult.currencies.'.($this->baseLocation?->country_code ?? ''), 'EUR');
    }

    public function activeSubscription(): ?Subscription
    {
        return $this->subscriptions()->current()->orderByDesc('ends_at')->first();
    }

    public function hasActiveSubscription(): bool
    {
        return $this->subscriptions()->current()->exists();
    }

    /**
     * Public visibility rule (client decision + spreadsheet V4-008/V4-020):
     * published, active subscription (or within the tolerance days after it), and base city in an open market.
     */
    public function scopePubliclyVisible(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), 'published')
            ->whereHas('subscriptions', fn ($q) => $q->keepsProfileVisible())
            ->whereHas('baseLocation', fn ($q) => $q->where('effective_open', true)->where('is_active', true));
    }

    public function isPubliclyVisible(): bool
    {
        return static::query()->whereKey($this->id)->publiclyVisible()->exists();
    }

    /** Selected term ids of one dimension. */
    public function termIdsFor(string $dimensionKey): array
    {
        $dimensionIds = TaxonomyDimension::query()
            ->whereIn('entity', [...$this->types(), 'global'])
            ->where('key', $dimensionKey)
            ->pluck('id');

        return $this->terms()->whereIn('dimension_id', $dimensionIds)->pluck('taxonomy_terms.id')->all();
    }

    /** Replace the selected terms of one dimension, keeping the others. */
    public function syncDimension(TaxonomyDimension $dimension, array $termIds): void
    {
        $allowed = TaxonomyTerm::query()
            ->where('dimension_id', $dimension->id)
            ->selectable()
            ->whereIn('id', $termIds)
            ->pluck('id')
            ->all();

        $keep = $this->terms()->where('dimension_id', '!=', $dimension->id)->pluck('taxonomy_terms.id')->all();
        $this->terms()->sync(array_merge($keep, $allowed));
    }

    public function typeLabel(): string
    {
        return __('profile_type.'.($this->isCombined() ? self::COMBINED : $this->type));
    }

    /**
     * Street lines of the address, only when the professional chose to show it.
     * The city, region and country come from the base city.
     *
     * @return list<string>
     */
    public function publicAddressLines(): array
    {
        if (! $this->address_public || blank($this->address)) {
            return [];
        }

        $street = implode(', ', array_filter([$this->address, $this->address_number, $this->address_complement]));

        return array_values(array_filter([$street, implode(' · ', array_filter([$this->address_neighbourhood, $this->postal_code]))]));
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar_path ? Storage::disk('public')->url($this->avatar_path) : null;
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path ? Storage::disk('public')->url($this->cover_path) : null;
    }

    public function publicUrl(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $segment = config("stigmacult.profile_types.{$this->type}.segment.{$locale}");

        return route('profiles.show', [
            'locale' => config("stigmacult.locales.{$locale}.url"),
            'type' => $segment,
            'slug' => $this->slug,
        ]);
    }

    /**
     * Profile completeness, shown as a progress bar. Never used for ranking
     * against other filters, only as the tie-break the client approved.
     */
    public function computeCompleteness(): int
    {
        $checks = [
            filled($this->name),
            filled($this->bio),
            filled($this->avatar_path),
            filled($this->base_location_id),
            filled($this->instagram) || filled($this->whatsapp) || filled($this->phone) || filled($this->website) || filled($this->public_email),
            $this->terms()->exists(),
        ];

        $dimensions = TaxonomyDimension::query()
            ->whereIn('entity', $this->types())
            ->where('is_active', true)
            ->whereHas('terms', fn ($q) => $q->selectable())
            ->pluck('id');

        $filled = $this->terms()->whereIn('dimension_id', $dimensions)->distinct()->count('dimension_id');
        $checks[] = $dimensions->count() > 0 && $filled >= $dimensions->count();
        $checks[] = $this->type !== 'studio' || filled($this->address);

        return (int) round(100 * count(array_filter($checks)) / count($checks));
    }

    public function refreshCompleteness(): void
    {
        $this->forceFill(['completeness' => $this->computeCompleteness()])->saveQuietly();
    }
}
