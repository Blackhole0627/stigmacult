<?php

namespace App\Models;

use App\Models\Concerns\TranslatesWithFallback;
use App\Support\Text;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Any level of the geography: country, state/district/autonomous region, city/municipality.
 *
 * is_active  = the place is listed in forms and filters.
 * is_open    = the market is open (profiles there can be public). Null inherits from the parent.
 */
class Location extends Model
{
    use HasFactory, HasUuids, TranslatesWithFallback;

    public const CITY_TYPES = ['city', 'municipality'];

    public const REGION_TYPES = ['state', 'district', 'autonomous_region'];

    protected $guarded = [];

    public array $translatable = ['name'];

    protected $casts = [
        'is_active' => 'boolean',
        'is_open' => 'boolean',
        'effective_open' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $location) {
            $location->name_normalized = Text::normalize($location->getTranslation('name', 'pt_BR', false)
                ?: $location->getTranslation('name', 'pt_PT', false));
            $location->slug = $location->slug ?: Str::slug($location->label('pt_PT'));
            $location->depth = $location->parent ? $location->parent->depth + 1 : 0;
            $location->country_code = $location->country_code ?: $location->parent?->country_code;

            // No duplicate place inside the same parent, ignoring accents and case.
            $duplicate = static::query()
                ->where('parent_id', $location->parent_id)
                ->where(fn ($q) => $q->where('name_normalized', $location->name_normalized)->orWhere('slug', $location->slug))
                ->when($location->exists, fn ($q) => $q->whereKeyNot($location->getKey()))
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'name' => __('A place with this name already exists in the same region.'),
                ]);
            }

            $parentOpen = $location->parent ? $location->parent->effective_open : false;
            $location->effective_open = $location->is_open ?? $parentOpen;
        });

        // Opening or closing a country/region cascades to the places that inherit.
        static::saved(function (self $location) {
            if ($location->wasChanged('effective_open') || $location->wasRecentlyCreated) {
                static::refreshOpenTree($location);
            }
        });
    }

    public static function refreshOpenTree(self $root): void
    {
        // One bulk update per level: children that inherit take the parent's value,
        // children with their own decision keep it.
        $queue = [$root->fresh()];
        while ($node = array_shift($queue)) {
            static::query()->where('parent_id', $node->id)->whereNull('is_open')
                ->update(['effective_open' => $node->effective_open]);
            static::query()->where('parent_id', $node->id)->whereNotNull('is_open')
                ->update(['effective_open' => DB::raw('is_open')]);

            foreach (static::query()->where('parent_id', $node->id)->whereNotIn('type', self::CITY_TYPES)->get() as $child) {
                $queue[] = $child;
            }
        }
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function scopeCities(Builder $query): void
    {
        $query->whereIn('type', self::CITY_TYPES);
    }

    /** Places a professional can pick: active and in an open market. */
    public function scopeAvailable(Builder $query): void
    {
        $query->where('is_active', true)->where('effective_open', true);
    }

    /** "Porto, Porto · Portugal" style label for pickers. */
    public function fullLabel(?string $locale = null): string
    {
        $parts = [$this->label($locale)];
        $parent = $this->parent;
        if ($parent && $parent->type !== 'country') {
            $parts[] = $parent->admin_code && $parent->country_code === 'BR' ? $parent->admin_code : $parent->label($locale);
            $parent = $parent->parent;
        }
        if ($parent) {
            $parts[] = $parent->label($locale);
        }

        return implode(', ', $parts);
    }

    /** Ancestors from the country down to this place. */
    public function lineage(): array
    {
        $chain = [];
        $node = $this;
        while ($node) {
            array_unshift($chain, $node);
            $node = $node->parent;
        }

        return $chain;
    }
}
