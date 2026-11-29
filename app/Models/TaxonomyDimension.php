<?php

namespace App\Models;

use App\Models\Concerns\TranslatesWithFallback;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaxonomyDimension extends Model
{
    use HasFactory, TranslatesWithFallback;

    protected $guarded = [];

    public array $translatable = ['name'];

    protected $casts = ['is_active' => 'boolean'];

    public function terms(): HasMany
    {
        return $this->hasMany(TaxonomyTerm::class, 'dimension_id');
    }

    public static function for(string $entity, string $key): ?self
    {
        return static::query()->where('entity', $entity)->where('key', $key)->first();
    }
}
