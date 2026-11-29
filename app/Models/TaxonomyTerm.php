<?php

namespace App\Models;

use App\Models\Concerns\TranslatesWithFallback;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * One item of the master base. The UUID from the spreadsheet is the key
 * and is never changed or reused. Items are deactivated, never deleted.
 */
class TaxonomyTerm extends Model
{
    use HasFactory, HasUuids, TranslatesWithFallback;

    public const STATUSES = ['active', 'reserved', 'disabled', 'draft'];

    protected $guarded = [];

    public array $translatable = ['name', 'slug'];

    protected $casts = [
        'is_selectable' => 'boolean',
        'is_filterable' => 'boolean',
        'is_informative' => 'boolean',
        'includes_descendants' => 'boolean',
        'is_public' => 'boolean',
        'is_indexable' => 'boolean',
        'needs_legal_review' => 'boolean',
        'import_mvp' => 'boolean',
    ];

    /**
     * Home page card image: the one uploaded in the admin, otherwise the default
     * shipped in public/images/cards/{code}.webp, otherwise none. The default carries
     * its modified time so browsers fetch a replaced file instead of a cached one.
     */
    public function cardImageUrl(): ?string
    {
        if ($this->image_path) {
            return Storage::disk('public')->url($this->image_path);
        }

        $default = 'images/cards/'.$this->code.'.webp';
        $path = public_path($default);

        return is_file($path) ? asset($default).'?v='.filemtime($path) : null;
    }

    public function dimension(): BelongsTo
    {
        return $this->belongsTo(TaxonomyDimension::class, 'dimension_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function aliases(): HasMany
    {
        return $this->hasMany(TaxonomyAlias::class, 'term_id');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', 'active');
    }

    /** Rule from the spreadsheet: Estado=Ativo and Selecionável no Cadastro=Sim. */
    public function scopeSelectable(Builder $query): void
    {
        $query->active()->where('is_selectable', true);
    }

    /** Rule from the spreadsheet: Estado=Ativo and Usável como Filtro=Sim. */
    public function scopeFilterable(Builder $query): void
    {
        $query->active()->where('is_filterable', true);
    }

    /** Rule from the spreadsheet: Estado=Ativo and Visível Publicamente=Sim. */
    public function scopePubliclyVisible(Builder $query): void
    {
        $query->active()->where('is_public', true);
    }

    /**
     * Options of a dimension for a form, as a nested tree.
     * Hidden internal parents (like "Tatuagem Manual") are skipped and
     * their selectable children are lifted one level up (rule V5.4-003).
     *
     * @return Collection<int, array{term: self, children: array}>
     */
    public static function selectableTree(TaxonomyDimension $dimension): Collection
    {
        return static::tree($dimension, 'is_selectable');
    }

    /**
     * Options of a dimension for the search filters (Usável como Filtro = Sim).
     *
     * @return Collection<int, array{term: self, children: array}>
     */
    public static function filterTree(TaxonomyDimension $dimension): Collection
    {
        return static::tree($dimension, 'is_filterable');
    }

    /**
     * Active terms of a dimension as a tree. Terms without $flag are skipped and
     * their children lifted one level up.
     *
     * @return Collection<int, array{term: self, children: array}>
     */
    private static function tree(TaxonomyDimension $dimension, string $flag): Collection
    {
        $terms = static::query()
            ->where('dimension_id', $dimension->id)
            ->active()
            ->orderBy('sort_order')
            ->get();

        $byParent = $terms->groupBy(fn (self $t) => $t->parent_id ?? 'root');
        $ids = $terms->pluck('id')->flip();

        $build = function (self $term) use (&$build, $byParent, $flag): array {
            $children = [];
            foreach ($byParent->get($term->id, []) as $child) {
                array_push($children, ...$build($child));
            }

            return $term->{$flag} ? [['term' => $term, 'children' => $children]] : $children;
        };

        // Roots are terms without a parent, or whose parent is outside this dimension/active set.
        $result = [];
        foreach ($terms->filter(fn (self $t) => $t->parent_id === null || ! $ids->has($t->parent_id)) as $root) {
            array_push($result, ...$build($root));
        }

        return collect($result);
    }

    /**
     * Ids that match a search for this term: the term itself, every sub-item
     * below it, and the families above it (a profile that ticked a whole family
     * does every style in it).
     *
     * @param  Collection<int, self>  $dimensionTerms  all terms of the same dimension
     * @return list<string>
     */
    public function matchingIds(Collection $dimensionTerms): array
    {
        $byParent = $dimensionTerms->groupBy(fn (self $t) => $t->parent_id ?? 'root');
        $byId = $dimensionTerms->keyBy('id');

        $ids = [$this->id];
        $queue = [$this->id];
        while ($queue) {
            foreach ($byParent->get(array_shift($queue), []) as $child) {
                $ids[] = $child->id;
                $queue[] = $child->id;
            }
        }

        $parent = $byId->get($this->parent_id);
        while ($parent) {
            if ($parent->is_selectable) {
                $ids[] = $parent->id;
            }
            $parent = $byId->get($parent->parent_id);
        }

        return array_values(array_unique($ids));
    }

    /** Find a term by its URL slug in a language, falling back to the other Portuguese variant and English. */
    public static function findBySlug(string $slug, ?string $locale = null): ?self
    {
        $locale ??= app()->getLocale();
        foreach (array_unique([$locale, 'pt_PT', 'pt_BR', 'en']) as $candidate) {
            $term = static::query()->active()->where("slug->{$candidate}", $slug)->first();
            if ($term) {
                return $term;
            }
        }

        return null;
    }

    public function slugFor(?string $locale = null): string
    {
        return $this->label($locale, 'slug') ?: Str::slug($this->label($locale));
    }
}
