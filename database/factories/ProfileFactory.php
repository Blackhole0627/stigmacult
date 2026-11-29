<?php

namespace Database\Factories;

use App\Models\Location;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Profile>
 */
class ProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => 'tattoo_artist',
            'name' => fake()->name(),
            'headline' => fake()->sentence(6),
            'bio' => fake()->paragraph(),
            'instagram' => fake()->userName(),
            'status' => 'published',
            'onboarding_step' => 5,
            'published_at' => now(),
        ];
    }

    public function draft(int $step = 2): static
    {
        return $this->state(fn () => ['status' => 'draft', 'onboarding_step' => $step, 'published_at' => null]);
    }

    public function ofType(string $type): static
    {
        return $this->state(fn () => ['type' => $type, 'address' => $type === 'studio' ? fake()->streetAddress() : null]);
    }

    public function in(Location $city): static
    {
        return $this->state(fn () => ['base_location_id' => $city->id]);
    }

    /** Published, in the given city, with a current subscription: visible to the public. */
    public function visibleIn(Location $city): static
    {
        return $this->in($city)->afterCreating(fn (Profile $profile) => $profile->subscriptions()->create([
            'source' => 'manual',
            'kind' => 'founder',
            'status' => 'active',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addYear(),
            'reason' => 'Factory',
        ]));
    }
}
