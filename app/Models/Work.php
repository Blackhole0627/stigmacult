<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

/**
 * A portfolio piece, an available project (flash) or a photo of a studio's space.
 * All live here but are separate areas with their own statuses.
 */
class Work extends Model
{
    use HasFactory;

    public const KINDS = ['portfolio', 'project', 'space'];

    /** @var array<string, list<string>> */
    public const STATUSES = [
        'portfolio' => ['published', 'hidden'],
        'project' => ['available', 'reserved', 'completed', 'hidden'],
        'space' => ['published', 'hidden'],
    ];

    /** Statuses shown on the public profile. */
    public const PUBLIC_STATUSES = [
        'portfolio' => ['published'],
        'project' => ['available', 'reserved'],
        'space' => ['published'],
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'price' => 'decimal:2',
        'published_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $work) {
            $work->uuid ??= (string) Str::uuid();
            $work->sort_order = $work->sort_order ?: (int) static::query()
                ->where('profile_id', $work->profile_id)->where('kind', $work->kind)->max('sort_order') + 1;
        });

        // Image files go with the piece.
        static::deleting(function (self $work) {
            $work->images->each->delete();
        });
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(WorkImage::class)->orderBy('sort_order');
    }

    public function terms(): BelongsToMany
    {
        return $this->belongsToMany(TaxonomyTerm::class, 'term_work', 'work_id', 'term_id');
    }

    /** The project this portfolio piece came from. */
    public function source(): BelongsTo
    {
        return $this->belongsTo(self::class, 'source_work_id');
    }

    /** The portfolio piece this project became. */
    public function convertedTo(): HasOne
    {
        return $this->hasOne(self::class, 'source_work_id');
    }

    public function scopePortfolio(Builder $query): void
    {
        $query->where('kind', 'portfolio');
    }

    public function scopeProjects(Builder $query): void
    {
        $query->where('kind', 'project');
    }

    public function scopePubliclyListed(Builder $query): void
    {
        $query->where(function (Builder $query) {
            foreach (self::PUBLIC_STATUSES as $kind => $statuses) {
                $query->orWhere(fn (Builder $query) => $query->where('kind', $kind)->whereIn('status', $statuses));
            }
        })->whereHas('images');
    }

    /**
     * Galleries a profile type has: studios show their space, artists and piercers their projects.
     *
     * @return list<string>
     */
    public static function kindsFor(string $profileType): array
    {
        return $profileType === 'studio' ? ['portfolio', 'space'] : ['portfolio', 'project'];
    }

    public function isProject(): bool
    {
        return $this->kind === 'project';
    }

    public function isPublic(): bool
    {
        return in_array($this->status, self::PUBLIC_STATUSES[$this->kind], true);
    }

    public function coverImage(): ?WorkImage
    {
        return $this->relationLoaded('images') ? $this->images->first() : $this->images()->first();
    }

    public function priceLabel(?string $locale = null): ?string
    {
        if ($this->price === null || ! $this->currency) {
            return null;
        }

        $locale = str_replace('_', '-', $locale ?? app()->getLocale());

        return Number::currency((float) $this->price, $this->currency, $locale, precision: fmod((float) $this->price, 1.0) ? 2 : 0);
    }

    /**
     * A finished project becomes a new portfolio piece. The project stays
     * (status "completed") and the new piece points back to it.
     */
    public function convertToPortfolio(): self
    {
        abort_unless($this->isProject() && ! $this->convertedTo()->exists(), 422);

        return DB::transaction(function () {
            $piece = $this->profile->works()->create([
                'kind' => 'portfolio',
                'status' => 'published',
                'title' => $this->title,
                'description' => $this->description,
                'source_work_id' => $this->id,
                'published_at' => now(),
            ]);

            foreach ($this->images as $image) {
                $piece->images()->create([
                    'path' => self::copyFile($image->path),
                    'thumb_path' => self::copyFile($image->thumb_path),
                    'width' => $image->width,
                    'height' => $image->height,
                    'sort_order' => $image->sort_order,
                ]);
            }
            $piece->terms()->sync($this->terms()->pluck('taxonomy_terms.id'));

            $this->update(['status' => 'completed', 'completed_at' => now()]);

            return $piece;
        });
    }

    private static function copyFile(string $path): string
    {
        $copy = preg_replace('/(\.\w+)$/', '-'.Str::lower(Str::random(6)).'$1', $path);
        Storage::disk('public')->copy($path, $copy);

        return $copy;
    }
}
