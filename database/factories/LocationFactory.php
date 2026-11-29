<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->city();

        return [
            'code' => 'T-'.Str::upper(Str::random(10)),
            'type' => 'city',
            'country_code' => 'PT',
            'name' => ['pt_BR' => $name, 'pt_PT' => $name],
            'slug' => Str::slug($name),
            'is_active' => true,
            'is_open' => null,
        ];
    }

    public function country(string $iso = 'PT', bool $open = true): static
    {
        $name = $iso === 'BR' ? 'Brasil' : 'Portugal';

        return $this->state(fn () => [
            'code' => $iso.'-'.Str::upper(Str::random(4)),
            'type' => 'country',
            'country_code' => $iso,
            'name' => ['pt_BR' => $name.' '.Str::random(4), 'pt_PT' => $name],
            'is_open' => $open,
        ]);
    }

    public function region(Location $country): static
    {
        return $this->state(fn () => [
            'type' => $country->country_code === 'BR' ? 'state' : 'district',
            'parent_id' => $country->id,
            'country_code' => $country->country_code,
        ]);
    }

    public function cityIn(Location $region): static
    {
        return $this->state(fn () => [
            'type' => $region->country_code === 'BR' ? 'city' : 'municipality',
            'parent_id' => $region->id,
            'country_code' => $region->country_code,
        ]);
    }

    public function named(string $name): static
    {
        return $this->state(fn () => ['name' => ['pt_BR' => $name, 'pt_PT' => $name], 'slug' => Str::slug($name)]);
    }
}
