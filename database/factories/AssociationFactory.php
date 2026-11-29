<?php

namespace Database\Factories;

use App\Models\Association;
use App\Models\Profile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Association>
 */
class AssociationFactory extends Factory
{
    public function definition(): array
    {
        $professional = Profile::factory();

        return [
            'professional_id' => $professional,
            'studio_id' => Profile::factory()->ofType('studio'),
            'requested_by_id' => fn (array $attributes) => $attributes['professional_id'],
            'status' => 'pending',
        ];
    }

    public function active(): static
    {
        return $this->state(fn () => ['status' => 'active', 'responded_at' => now()]);
    }

    public function between(Profile $professional, Profile $studio): static
    {
        return $this->state(fn () => [
            'professional_id' => $professional->id,
            'studio_id' => $studio->id,
            'requested_by_id' => $professional->id,
        ]);
    }
}
