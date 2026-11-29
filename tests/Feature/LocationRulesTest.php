<?php

namespace Tests\Feature;

use App\Models\Location;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LocationRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_duplicate_city_in_the_same_region_is_rejected_ignoring_accents_and_case(): void
    {
        $country = Location::factory()->country('PT')->create();
        $district = Location::factory()->region($country)->named('Faro')->create();
        Location::factory()->cityIn($district)->named('Lagoa')->create();

        $this->expectException(ValidationException::class);
        Location::factory()->cityIn($district)->named('LAGÔA')->create();
    }

    public function test_the_same_city_name_is_allowed_in_different_regions(): void
    {
        $country = Location::factory()->country('PT')->create();
        $faro = Location::factory()->region($country)->named('Faro')->create();
        $azores = Location::factory()->region($country)->named('Açores')->create();

        Location::factory()->cityIn($faro)->named('Lagoa')->create();
        Location::factory()->cityIn($azores)->named('Lagoa')->create();

        $this->assertSame(2, Location::where('name_normalized', 'lagoa')->count());
    }

    public function test_opening_and_closing_a_market_cascades_but_keeps_explicit_decisions(): void
    {
        $country = Location::factory()->country('BR', open: false)->create();
        $sp = Location::factory()->region($country)->named('São Paulo')->create();
        $rj = Location::factory()->region($country)->named('Rio de Janeiro')->create(['is_open' => false]);
        $city = Location::factory()->cityIn($sp)->named('Campinas')->create();
        $rio = Location::factory()->cityIn($rj)->named('Niterói')->create();

        $this->assertFalse($city->fresh()->effective_open);

        $country->update(['is_open' => true]);

        $this->assertTrue($sp->fresh()->effective_open);
        $this->assertTrue($city->fresh()->effective_open);
        $this->assertFalse($rj->fresh()->effective_open, 'A region closed on purpose stays closed.');
        $this->assertFalse($rio->fresh()->effective_open);
    }
}
