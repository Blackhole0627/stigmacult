<?php

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'country_code' => 'PT',
            'currency' => 'EUR',
            'name' => ['pt_BR' => 'Anual', 'pt_PT' => 'Anual', 'en' => 'Yearly'],
            'months' => 12,
            'price_cents' => 19000,
            'is_active' => true,
        ];
    }

    public function monthly(): static
    {
        return $this->state(fn () => [
            'name' => ['pt_BR' => 'Mensal', 'pt_PT' => 'Mensal', 'en' => 'Monthly'],
            'months' => 1,
            'price_cents' => 1900,
        ]);
    }

    public function brazil(): static
    {
        return $this->state(fn () => ['country_code' => 'BR', 'currency' => 'BRL', 'price_cents' => 49000]);
    }
}
