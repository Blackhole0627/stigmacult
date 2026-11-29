<?php

namespace Tests\Feature;

use App\Livewire\Onboarding;
use App\Models\Location;
use App\Models\Plan;
use App\Models\Profile;
use App\Models\TaxonomyTerm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Home page search box and the "Sou profissional" page (first round of client changes).
 */
class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    private Location $portugal;

    private Location $brazil;

    protected function setUp(): void
    {
        parent::setUp();
        URL::defaults(['locale' => 'pt-pt']);

        $this->portugal = Location::factory()->country('PT')->create();
        $this->brazil = Location::factory()->country('BR')->create();
    }

    public function test_the_home_search_offers_each_open_country_and_the_professionals_page(): void
    {
        $city = Location::factory()->cityIn(Location::factory()->region($this->portugal)->create())->create();
        Profile::factory()->visibleIn($city)->create();

        $this->get('/pt-pt')
            ->assertOk()
            ->assertSee($this->portugal->label())
            ->assertSee($this->brazil->label())
            ->assertSee('Novos no STIGMACULT')
            ->assertSee('Sou profissional')
            ->assertSee(route('professionals'));
    }

    public function test_the_place_search_can_be_limited_to_one_country(): void
    {
        Location::factory()->cityIn(Location::factory()->region($this->portugal)->create())->named('Lisboa')->create();
        Location::factory()->cityIn(Location::factory()->region($this->brazil)->create())->named('Lins')->create();

        $this->getJson(route('places.search', ['q' => 'li']))->assertJsonCount(2);
        $this->getJson(route('places.search', ['q' => 'li', 'country' => 'BR']))
            ->assertJsonCount(1)
            ->assertJsonPath('0.label', fn (string $label) => str_starts_with($label, 'Lins'));
    }

    public function test_the_professionals_page_shows_the_annual_plan_of_the_market(): void
    {
        Plan::factory()->monthly()->create();
        Plan::factory()->create(['price_cents' => 2500]);
        Plan::factory()->brazil()->create();

        $this->get(route('professionals'))
            ->assertOk()
            ->assertSee('A sua arte merece ser encontrada.')
            ->assertSee('Assinatura anual')
            ->assertSee('25,00')
            ->assertDontSee('490,00')
            ->assertSee(route('onboarding', ['tipo' => 'studio']), false);
    }

    public function test_a_card_image_url_changes_when_the_shipped_file_is_replaced(): void
    {
        $withImage = TaxonomyTerm::factory()->create(['code' => 'TAT_IDN_01']);
        $withoutImage = TaxonomyTerm::factory()->create(['dimension_id' => $withImage->dimension_id]);
        $path = public_path('images/cards/TAT_IDN_01.webp');

        $this->assertSame(asset('images/cards/TAT_IDN_01.webp').'?v='.filemtime($path), $withImage->cardImageUrl());
        $this->assertNull($withoutImage->cardImageUrl());
    }

    public function test_a_card_on_the_professionals_page_preselects_the_profile_type(): void
    {
        Livewire::withQueryParams(['tipo' => 'body_piercer'])
            ->test(Onboarding::class)
            ->assertSet('type', 'body_piercer');

        Livewire::withQueryParams(['tipo' => 'nonsense'])
            ->test(Onboarding::class)
            ->assertSet('type', '');
    }
}
