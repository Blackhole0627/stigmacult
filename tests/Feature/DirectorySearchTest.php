<?php

namespace Tests\Feature;

use App\Livewire\Directory;
use App\Models\Location;
use App\Models\Profile;
use App\Models\TaxonomyDimension;
use App\Models\TaxonomyTerm;
use App\Services\DirectorySearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Directory search rules from the spreadsheet: OR inside a dimension, AND between
 * dimensions, families include their sub-items, only public profiles, clean SEO URLs.
 */
class DirectorySearchTest extends TestCase
{
    use RefreshDatabase;

    private Location $portugal;

    private Location $lisbonDistrict;

    private Location $lisbon;

    private Location $porto;

    private TaxonomyDimension $styles;

    private TaxonomyDimension $techniques;

    protected function setUp(): void
    {
        parent::setUp();
        URL::defaults(['locale' => 'pt-pt']);

        $this->portugal = Location::factory()->country('PT')->create(['slug' => 'portugal']);
        $this->lisbonDistrict = Location::factory()->region($this->portugal)->named('Lisboa')->create();
        $this->lisbon = Location::factory()->cityIn($this->lisbonDistrict)->named('Lisboa')->create();
        $this->porto = Location::factory()->cityIn(Location::factory()->region($this->portugal)->named('Porto')->create())->named('Porto')->create();

        $this->styles = TaxonomyDimension::factory()->forEntity('tattoo_artist', 'styles')->create();
        $this->techniques = TaxonomyDimension::factory()->forEntity('tattoo_artist', 'techniques')->create();
    }

    private function term(TaxonomyDimension $dimension, string $name, ?TaxonomyTerm $parent = null): TaxonomyTerm
    {
        $factory = $parent ? TaxonomyTerm::factory()->childOf($parent) : TaxonomyTerm::factory()->in($dimension);

        return $factory->create([
            'name' => ['pt_BR' => $name, 'pt_PT' => $name, 'en' => $name],
            'slug' => ['pt_BR' => str($name)->slug(), 'pt_PT' => str($name)->slug(), 'en' => str($name)->slug()],
        ]);
    }

    /** @param list<TaxonomyTerm> $terms */
    private function artist(Location $city, array $terms = [], string $name = 'Artist'): Profile
    {
        $profile = Profile::factory()->visibleIn($city)->create(['name' => $name]);
        $profile->terms()->attach(collect($terms)->pluck('id'));

        return $profile;
    }

    /** @return list<string> */
    private function names(DirectorySearch $search): array
    {
        return $search->results(50)->pluck('name')->sort()->values()->all();
    }

    public function test_only_public_profiles_of_the_type_are_listed(): void
    {
        $this->artist($this->lisbon, name: 'Ana');
        Profile::factory()->in($this->lisbon)->create(['name' => 'No subscription']);
        Profile::factory()->visibleIn($this->lisbon)->draft()->create(['name' => 'Draft']);
        Profile::factory()->ofType('studio')->visibleIn($this->lisbon)->create(['name' => 'Studio']);

        $this->assertSame(['Ana'], $this->names(new DirectorySearch('tattoo_artist')));

        $this->get('/pt-pt/tatuadores')->assertOk()->assertSee('Ana')->assertDontSee('No subscription')->assertDontSee('Draft');
    }

    public function test_a_place_matches_the_base_city_the_service_cities_and_everything_below_it(): void
    {
        $this->artist($this->lisbon, name: 'Lisbon based');
        $this->artist($this->porto, name: 'Porto based')->serviceAreas()->attach($this->lisbon->id, ['sort_order' => 0]);
        $this->artist($this->porto, name: 'Only Porto');

        $this->assertSame(['Lisbon based', 'Porto based'], $this->names(new DirectorySearch('tattoo_artist', $this->lisbon)));
        $this->assertSame(['Lisbon based', 'Porto based'], $this->names(new DirectorySearch('tattoo_artist', $this->lisbonDistrict)));
        $this->assertCount(3, $this->names(new DirectorySearch('tattoo_artist', $this->portugal)));
    }

    public function test_or_inside_a_dimension_and_between_dimensions(): void
    {
        $fineLine = $this->term($this->styles, 'Fine Line');
        $blackwork = $this->term($this->styles, 'Blackwork');
        $dotwork = $this->term($this->techniques, 'Dotwork');

        $this->artist($this->lisbon, [$fineLine], 'A');
        $this->artist($this->lisbon, [$blackwork, $dotwork], 'B');
        $this->artist($this->lisbon, [$fineLine, $dotwork], 'C');

        $this->assertSame(['A', 'B', 'C'], $this->names(new DirectorySearch('tattoo_artist', termIds: [$fineLine->id, $blackwork->id])));
        $this->assertSame(['B', 'C'], $this->names(new DirectorySearch('tattoo_artist', termIds: [$fineLine->id, $blackwork->id, $dotwork->id])));
    }

    public function test_a_family_includes_its_sub_items_and_a_ticked_family_matches_a_sub_item(): void
    {
        $family = $this->term($this->styles, 'Linha e Minimalismo');
        $fineLine = $this->term($this->styles, 'Fine Line', $family);
        $other = $this->term($this->styles, 'Realismo');

        $this->artist($this->lisbon, [$fineLine], 'Picked the sub-item');
        $this->artist($this->lisbon, [$family], 'Picked the family');
        $this->artist($this->lisbon, [$other], 'Other style');

        $this->assertSame(['Picked the family', 'Picked the sub-item'], $this->names(new DirectorySearch('tattoo_artist', termIds: [$family->id])));
        $this->assertSame(['Picked the family', 'Picked the sub-item'], $this->names(new DirectorySearch('tattoo_artist', termIds: [$fineLine->id])));
    }

    public function test_profiles_based_in_the_searched_place_come_before_those_that_only_serve_it(): void
    {
        $visitor = $this->artist($this->porto, name: 'Serves Lisbon');
        $visitor->forceFill(['completeness' => 100])->save();
        $visitor->serviceAreas()->attach($this->lisbon->id, ['sort_order' => 0]);
        $this->artist($this->lisbon, name: 'Based in Lisbon')->forceFill(['completeness' => 30])->save();

        $this->assertSame(['Based in Lisbon', 'Serves Lisbon'], (new DirectorySearch('tattoo_artist', $this->lisbon))->results(10)->pluck('name')->all());
        $this->assertSame(['Based in Lisbon', 'Serves Lisbon'], (new DirectorySearch('tattoo_artist', $this->lisbonDistrict))->results(10)->pluck('name')->all());
        $this->assertSame(['Serves Lisbon', 'Based in Lisbon'], (new DirectorySearch('tattoo_artist'))->results(10)->pluck('name')->all());
    }

    public function test_order_never_depends_on_the_plan(): void
    {
        $complete = $this->artist($this->lisbon, name: 'Complete');
        $complete->forceFill(['completeness' => 100])->save();
        $founder = $this->artist($this->lisbon, name: 'Founder');
        $founder->forceFill(['completeness' => 40])->save();
        $founder->subscriptions()->update(['kind' => 'paid']);

        $this->assertSame(['Complete', 'Founder'], (new DirectorySearch('tattoo_artist'))->results(10)->pluck('name')->all());
    }

    public function test_clean_landing_pages_are_indexable_and_filtered_ones_are_not(): void
    {
        $fineLine = $this->term($this->styles, 'Fine Line');
        $this->artist($this->lisbon, [$fineLine], 'Ana');

        $path = '/pt-pt/tatuadores/portugal/lisboa/lisboa/fine-line';
        $this->get($path)
            ->assertOk()
            ->assertSee('<title>Fine Line · Tatuadores em Lisboa · STIGMACULT</title>', false)
            ->assertSee('<meta name="robots" content="index, follow">', false)
            ->assertSee('<link rel="canonical" href="'.url($path).'">', false)
            ->assertSee('hreflang="pt-BR" href="'.url('/pt-br/tatuadores/portugal/lisboa/lisboa/fine-line').'"', false);

        $this->get('/pt-pt/tatuadores/portugal/lisboa?q=ana')->assertOk()->assertSee('noindex, nofollow', false);
        $this->get('/pt-pt/tatuadores/portugal/porto')->assertOk()->assertSee('noindex, nofollow', false);
    }

    public function test_unknown_places_and_terms_are_not_found(): void
    {
        $this->get('/pt-pt/tatuadores/portugal/atlantida')->assertNotFound();
        $this->get('/pt-pt/tatuadores/espanha')->assertNotFound();
        $this->get('/en/tattoo-artists')->assertNotFound();
    }

    public function test_changing_filters_updates_the_results_and_the_address(): void
    {
        $fineLine = $this->term($this->styles, 'Fine Line');
        $blackwork = $this->term($this->styles, 'Blackwork');
        $this->artist($this->lisbon, [$fineLine], 'Ana');
        $this->artist($this->porto, [$blackwork], 'Rui');
        app()->setLocale('pt_PT');

        Livewire::test(Directory::class, ['locale' => 'pt-pt', 'directory' => 'tatuadores', 'path' => null])
            ->assertSee('Ana')
            ->assertSee('Rui')
            ->call('setLocation', $this->lisbon->id)
            ->assertSee('Ana')
            ->assertDontSee('Rui')
            ->assertDispatched('directory-address', url: url('/pt-pt/tatuadores/portugal/lisboa/lisboa'))
            ->set('termIds', [$blackwork->id])
            ->assertSee('Nenhum perfil encontrado')
            ->call('clearLocation')
            ->assertSee('Rui')
            ->assertDispatched('directory-address', url: url('/pt-pt/tatuadores/blackwork'));
    }
}
