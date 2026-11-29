<?php

namespace Database\Factories;

use App\Models\Profile;
use App\Models\Work;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Work>
 */
class WorkFactory extends Factory
{
    public function definition(): array
    {
        return [
            'profile_id' => Profile::factory(),
            'kind' => 'portfolio',
            'status' => 'published',
            'title' => ucfirst(fake()->words(3, true)),
            'description' => fake()->sentence(12),
            'published_at' => now(),
        ];
    }

    /** An available project (flash) with a price. */
    public function project(string $status = 'available'): static
    {
        return $this->state(fn () => [
            'kind' => 'project',
            'status' => $status,
            'price' => fake()->numberBetween(80, 600),
            'currency' => 'EUR',
        ]);
    }

    public function hidden(): static
    {
        return $this->state(fn () => ['status' => 'hidden']);
    }

    /** Adds a stored image row (no real file) so the piece counts as listed. */
    public function withImage(): static
    {
        return $this->afterCreating(fn (Work $work) => $work->images()->create([
            'path' => 'works/test/'.$work->uuid.'.webp',
            'thumb_path' => 'works/test/'.$work->uuid.'-thumb.webp',
            'width' => 1200,
            'height' => 1500,
        ]));
    }
}
