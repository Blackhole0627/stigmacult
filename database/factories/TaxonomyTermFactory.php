<?php

namespace Database\Factories;

use App\Models\TaxonomyDimension;
use App\Models\TaxonomyTerm;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TaxonomyTerm>
 */
class TaxonomyTermFactory extends Factory
{
    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->words(2, true));

        return [
            'code' => 'T_'.Str::upper(Str::random(8)),
            'dimension_id' => TaxonomyDimension::factory(),
            'entity' => 'tattoo_artist',
            'level' => 1,
            'status' => 'active',
            'name' => ['pt_BR' => $name, 'pt_PT' => $name, 'en' => $name],
            'slug' => ['pt_BR' => Str::slug($name), 'pt_PT' => Str::slug($name), 'en' => Str::slug($name)],
            'is_selectable' => true,
            'is_filterable' => true,
            'is_public' => true,
            'is_indexable' => true,
            'sort_order' => fake()->numberBetween(1, 500),
            'import_mvp' => true,
        ];
    }

    public function in(TaxonomyDimension $dimension): static
    {
        return $this->state(fn () => ['dimension_id' => $dimension->id, 'entity' => $dimension->entity]);
    }

    public function childOf(TaxonomyTerm $parent): static
    {
        return $this->state(fn () => [
            'parent_id' => $parent->id,
            'dimension_id' => $parent->dimension_id,
            'entity' => $parent->entity,
            'level' => $parent->level + 1,
        ]);
    }

    public function reserved(): static
    {
        return $this->state(fn () => ['status' => 'reserved', 'is_selectable' => false, 'is_filterable' => false, 'is_public' => false]);
    }

    /** Internal grouping like "Tatuagem Manual": active, but never shown as an option. */
    public function hiddenGroup(): static
    {
        return $this->state(fn () => ['is_selectable' => false, 'is_filterable' => false, 'is_public' => false]);
    }
}
