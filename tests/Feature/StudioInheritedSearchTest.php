<?php

namespace Tests\Feature;

use App\Models\Association;
use App\Models\Location;
use App\Models\Profile;
use App\Models\TaxonomyDimension;
use App\Models\TaxonomyTerm;
use App\Services\DirectorySearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Studio search by the specialisation of its artists (master base EST_HER_01..04):
 * only confirmed links to public professionals count, and all filters of one
 * professional type must be met by the same professional.
 */
class StudioInheritedSearchTest extends TestCase
{
    use RefreshDatabase;

    private Location $lisbon;

    private TaxonomyDimension $styles;

    private TaxonomyTerm $fineLine;

    private TaxonomyTerm $realism;

    private TaxonomyTerm $handpoke;

    private TaxonomyTerm $septum;

    private TaxonomyTerm $english;

    protected function setUp(): void
    {
        parent::setUp();
        URL::defaults(['locale' => 'pt-pt']);

        $country = Location::factory()->country('PT')->create();
        $this->lisbon = Location::factory()->cityIn(Location::factory()->region($country)->create())->named('Lisboa')->create();

        $this->styles = TaxonomyDimension::factory()->forEntity('tattoo_artist', 'styles')->create();
        $this->fineLine = $this->term($this->styles, 'Fine Line');
        $this->realism = $this->term($this->styles, 'Realismo');
        $this->handpoke = $this->term(TaxonomyDimension::factory()->forEntity('tattoo_artist', 'techniques')->create(), 'Handpoke');
        $this->septum = $this->term(TaxonomyDimension::factory()->forEntity('body_piercer', 'procedures')->create(), 'Septo');
        $this->english = $this->term(TaxonomyDimension::factory()->forEntity('global', 'languages')->create(), 'Inglês');
        $this->term(TaxonomyDimension::factory()->forEntity('studio', 'services')->create(), 'Tatuagem');
    }

    private function term(TaxonomyDimension $dimension, string $name): TaxonomyTerm
    {
        return TaxonomyTerm::factory()->in($dimension)->create([
            'name' => ['pt_BR' => $name, 'pt_PT' => $name, 'en' => $name],
            'slug' => ['pt_BR' => str($name)->slug(), 'pt_PT' => str($name)->slug(), 'en' => str($name)->slug()],
        ]);
    }

    /** @param list<TaxonomyTerm> $terms */
    private function professional(array $terms, string $type = 'tattoo_artist', bool $visible = true): Profile
    {
        $factory = Profile::factory()->ofType($type);
        $profile = ($visible ? $factory->visibleIn($this->lisbon) : $factory->in($this->lisbon))->create();
        $profile->terms()->attach(collect($terms)->pluck('id'));

        return $profile;
    }

    private function studio(string $name, Profile ...$team): Profile
    {
        $studio = Profile::factory()->ofType('studio')->visibleIn($this->lisbon)->create(['name' => $name]);
        foreach ($team as $professional) {
            Association::factory()->between($professional, $studio)->active()->create();
        }

        return $studio;
    }

    /**
     * @param  list<TaxonomyTerm>  $terms
     * @return list<string>
     */
    private function studiosFor(array $terms): array
    {
        return (new DirectorySearch('studio', null, collect($terms)->pluck('id')->all()))->results(20)->pluck('name')->sort()->values()->all();
    }

    public function test_a_studio_is_found_by_the_styles_of_its_confirmed_public_artists(): void
    {
        $this->studio('Fine Line House', $this->professional([$this->fineLine]));
        $this->studio('Realism Lab', $this->professional([$this->realism]));
        $this->studio('Hidden Artist', $this->professional([$this->fineLine], visible: false));

        $pending = $this->studio('Pending Link');
        Association::factory()->between($this->professional([$this->fineLine]), $pending)->create();

        $this->assertSame(['Fine Line House'], $this->studiosFor([$this->fineLine]));
        $this->assertSame(['Fine Line House', 'Realism Lab'], $this->studiosFor([$this->fineLine, $this->realism]));
    }

    public function test_combined_tattoo_filters_must_be_met_by_the_same_artist(): void
    {
        $this->studio('Same Artist', $this->professional([$this->fineLine, $this->handpoke]));
        $this->studio('Two Artists', $this->professional([$this->fineLine]), $this->professional([$this->handpoke]));

        $this->assertSame(['Same Artist'], $this->studiosFor([$this->fineLine, $this->handpoke]));
    }

    public function test_tattoo_and_piercing_filters_can_be_met_by_different_professionals(): void
    {
        $this->studio('Full Studio', $this->professional([$this->fineLine]), $this->professional([$this->septum], 'body_piercer'));
        $this->studio('Tattoo Only', $this->professional([$this->fineLine]));

        $this->assertSame(['Full Studio'], $this->studiosFor([$this->fineLine, $this->septum]));
    }

    public function test_languages_count_the_studio_and_its_professionals(): void
    {
        $this->studio('Declared')->terms()->attach($this->english->id);
        $this->studio('Through Artist', $this->professional([$this->english]));
        $this->studio('Neither', $this->professional([$this->fineLine]));

        $this->assertSame(['Declared', 'Through Artist'], $this->studiosFor([$this->english]));
    }

    public function test_tooth_gems_is_left_out_of_the_studio_filters_but_stays_for_piercers(): void
    {
        $specialties = TaxonomyDimension::factory()->forEntity('body_piercer', 'specialties')->create();
        $this->term($specialties, 'Microdermal');
        $toothGems = $this->term($specialties, 'Tooth Gems');
        $toothGems->update(['code' => 'BP_ESP_RES_01']);
        $this->studio('Gem Studio', $this->professional([$toothGems], 'body_piercer'));
        $this->studio('Other Studio');

        $this->get(route('directory', ['directory' => 'estudios']))->assertOk()->assertSee('Microdermal')->assertDontSee('Tooth Gems');
        $this->get(route('directory', ['directory' => 'body-piercers']))->assertOk()->assertSee('Tooth Gems');

        // Typed into the address anyway, it does not narrow the studios.
        $this->assertSame(['Gem Studio', 'Other Studio'], $this->studiosFor([$toothGems]));
    }

    public function test_the_studio_directory_offers_the_artist_filters_and_reads_them_from_the_address(): void
    {
        $this->studio('Fine Line House', $this->professional([$this->fineLine]));
        $this->studio('Realism Lab', $this->professional([$this->realism]));

        $keys = DirectorySearch::filterDimensions('studio')->map(fn (TaxonomyDimension $d) => $d->entity.'.'.$d->key)->all();
        $this->assertSame(['studio.services', 'tattoo_artist.styles', 'tattoo_artist.techniques', 'body_piercer.procedures', 'global.languages'], $keys);

        $this->get(route('directory', ['directory' => 'estudios']).'?f=fine-line')
            ->assertOk()
            ->assertSee('Dos tatuadores do estúdio')
            ->assertSee('Fine Line House')
            ->assertDontSee('Realism Lab');
    }
}
