<?php

namespace App\Models;

use App\Models\Concerns\TranslatesWithFallback;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Number;

/**
 * A paid plan for one country, e.g. "Anual" for Portugal at 190 EUR for 12 months.
 */
class Plan extends Model
{
    use HasFactory, TranslatesWithFallback;

    protected $guarded = ['id'];

    public array $translatable = ['name', 'description'];

    protected $casts = [
        'is_active' => 'boolean',
        'months' => 'integer',
        'price_cents' => 'integer',
    ];

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** Active plans of a country, cheapest period first. */
    public function scopeForCountry(Builder $query, ?string $countryCode): void
    {
        $query->active()->where('country_code', $countryCode)->orderBy('sort_order')->orderBy('months');
    }

    public function price(): float
    {
        return $this->price_cents / 100;
    }

    public function priceLabel(?string $locale = null): string
    {
        return Number::currency($this->price(), $this->currency, str_replace('_', '-', $locale ?? app()->getLocale()));
    }

    /** Price per month, for plans longer than one month. */
    public function monthlyLabel(?string $locale = null): ?string
    {
        if ($this->months <= 1) {
            return null;
        }

        return Number::currency($this->price() / $this->months, $this->currency, str_replace('_', '-', $locale ?? app()->getLocale()));
    }
}
