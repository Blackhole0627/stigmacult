<?php

namespace Database\Factories;

use App\Models\TaxonomyDimension;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaxonomyDimension>
 */
class TaxonomyDimensionFactory extends Factory
{
    public function definition(): array
    {
        $label = fake()->unique()->word();

        return [
            'entity' => 'tattoo_artist',
            'key' => 'styles',
            'name' => ['pt_BR' => ucfirst($label), 'pt_PT' => ucfirst($label), 'en' => ucfirst($label)],
            'sort_order' => 1,
            'is_active' => true,
        ];
    }

    public function forEntity(string $entity, string $key, ?int $max = null): static
    {
        return $this->state(fn () => ['entity' => $entity, 'key' => $key, 'max_selections' => $max]);
    }
}
