<?php

namespace Tests\Feature;

use App\Livewire\Onboarding;
use App\Livewire\ProfileEditor;
use App\Models\Association;
use App\Models\Location;
use App\Models\Profile;
use App\Models\TaxonomyDimension;
use App\Models\TaxonomyTerm;
use App\Services\DirectorySearch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * A tattoo artist who is also a body piercer: one profile and one subscription,
 * listed in both directories, with the options of both types.
 */
class CombinedProfileTest extends TestCase
{
    use RefreshDatabase;

    private Location $lisbon;

    private TaxonomyTerm $fineLine;

    private TaxonomyTerm $septum;

    private TaxonomyDimension $tattooSpecialties;

    private TaxonomyDimension $piercerSpecialties;

    protected function setUp(): void
    {
        parent::setUp();
        URL::defaults(['locale' => 'pt-pt']);
        Notification::fake();

        $country = Location::factory()->country('PT')->create();
        $this->lisbon = Location::factory()->cityIn(Location::factory()->region($country)->create())->named('Lisboa')->create();

        $this->fineLine = TaxonomyTerm::factory()->in(TaxonomyDimension::factory()->forEntity('tattoo_artist', 'styles')->create())->create();
        $this->septum = TaxonomyTerm::factory()->in(TaxonomyDimension::factory()->forEntity('body_piercer', 'procedures')->create())->create();
        $this->tattooSpecialties = TaxonomyDimension::factory()->forEntity('tattoo_artist', 'specialties', max: 3)->create();
        $this->piercerSpecialties = TaxonomyDimension::factory()->forEntity('body_piercer', 'specialties')->create();
    }

    private function combined(): Profile
    {
        $profile = Profile::factory()->visibleIn($this->lisbon)->create(['secondary_type' => 'body_piercer']);
        $profile->terms()->attach([$this->fineLine->id, $this->septum->id]);

        return $profile;
    }

    public function test_signing_up_as_both_asks_for_styles_and_piercings(): void
    {
        $component = Livewire::test(Onboarding::class)
            ->set('type', Profile::COMBINED)
            ->set('name', 'Rita Agulha')
            ->set('email', 'rita@example.com')
            ->set('password', 'segredo-forte-2026')
            ->set('password_confirmation', 'segredo-forte-2026')
            ->set('acceptTerms', true)
            ->call('saveAccount')
            ->assertHasNoErrors()
            ->call('setBaseLocation', $this->lisbon->id, 'Lisboa')
            ->call('saveCities')
            ->assertSet('step', 3)
            ->assertSet('selections.styles', [])
            ->assertSet('selections.body_piercer__procedures', []);

        $component->set('selections.styles', [$this->fineLine->id])
            ->call('saveMain')
            ->assertHasErrors('selections.body_piercer__procedures')
            ->set('selections.body_piercer__procedures', [$this->septum->id])
            ->call('saveMain')
            ->assertHasNoErrors()
            ->assertSet('step', 4);

        $profile = Profile::query()->where('name', 'Rita Agulha')->firstOrFail();
        $this->assertSame(['tattoo_artist', 'body_piercer'], $profile->types());
        $this->assertEqualsCanonicalizing([$this->fineLine->id, $this->septum->id], $profile->terms()->pluck('taxonomy_terms.id')->all());
        $this->assertSame('Tatuador e Body Piercer', $profile->typeLabel());
    }

    public function test_the_signup_card_can_be_preselected_from_the_professionals_page(): void
    {
        Livewire::withQueryParams(['tipo' => Profile::COMBINED])
            ->test(Onboarding::class)
            ->assertSet('type', Profile::COMBINED)
            ->assertSee('Tatuador e Body Piercer');
    }

    public function test_a_combined_profile_is_listed_in_both_directories_with_the_right_tags(): void
    {
        $profile = $this->combined();

        $this->assertSame([$profile->id], (new DirectorySearch('tattoo_artist'))->results(10)->pluck('id')->all());
        $this->assertSame([$profile->id], (new DirectorySearch('body_piercer', null, [$this->septum->id]))->results(10)->pluck('id')->all());
        $this->assertSame(0, (new DirectorySearch('studio'))->count());

        $this->get(route('directory', ['directory' => 'body-piercers']))
            ->assertOk()
            ->assertSee($profile->name)
            ->assertSee($this->septum->label());
    }

    public function test_the_profile_page_names_the_second_role_on_its_options(): void
    {
        $profile = $this->combined();
        TaxonomyTerm::factory()->in($this->piercerSpecialties)->create(['name' => ['pt_PT' => 'Microdermal', 'pt_BR' => 'Microdermal', 'en' => 'Microdermal']]);
        $profile->terms()->attach(TaxonomyTerm::query()->where('dimension_id', $this->piercerSpecialties->id)->value('id'));

        $this->get($profile->publicUrl())
            ->assertOk()
            ->assertSee('Tatuador e Body Piercer')
            ->assertSee($this->piercerSpecialties->label().' · Body Piercer')
            ->assertSee('Microdermal');
    }

    public function test_the_editor_keeps_the_specialties_of_each_role_apart_and_can_turn_the_second_role_off(): void
    {
        $profile = Profile::factory()->in($this->lisbon)->create();
        $profile->terms()->attach($this->fineLine->id);
        $tattooSpecialty = TaxonomyTerm::factory()->in($this->tattooSpecialties)->create();
        $piercerSpecialty = TaxonomyTerm::factory()->in($this->piercerSpecialties)->create();

        $component = Livewire::actingAs($profile->user)
            ->test(ProfileEditor::class, ['locale' => 'pt-pt', 'profile' => $profile])
            ->assertSee('Também sou body piercer')
            ->set('alsoOtherType', true)
            ->assertSet('selections.body_piercer__specialties', [])
            ->set('selections.specialties', [$tattooSpecialty->id])
            ->set('selections.body_piercer__specialties', [$piercerSpecialty->id])
            ->call('saveDetails')
            // The piercings are required once the profile is also a body piercer.
            ->assertHasErrors('selections.body_piercer__procedures')
            ->set('selections.body_piercer__procedures', [$this->septum->id])
            ->call('saveDetails')
            ->assertHasNoErrors();

        $profile->refresh();
        $this->assertSame('body_piercer', $profile->secondary_type);
        $this->assertEqualsCanonicalizing([$this->fineLine->id, $tattooSpecialty->id, $piercerSpecialty->id, $this->septum->id], $profile->terms()->pluck('taxonomy_terms.id')->all());

        $component->set('alsoOtherType', false)->call('saveDetails')->assertHasNoErrors();

        $profile->refresh();
        $this->assertNull($profile->secondary_type);
        $this->assertEqualsCanonicalizing([$this->fineLine->id, $tattooSpecialty->id], $profile->terms()->pluck('taxonomy_terms.id')->all());
    }

    public function test_a_studio_team_card_shows_the_specialties_of_the_main_role_only(): void
    {
        $piercer = Profile::factory()->ofType('body_piercer')->visibleIn($this->lisbon)->create(['secondary_type' => 'tattoo_artist']);
        $piercer->terms()->attach([
            TaxonomyTerm::factory()->in($this->piercerSpecialties)->create(['name' => ['pt_PT' => 'Microdermal', 'pt_BR' => 'Microdermal']])->id,
            TaxonomyTerm::factory()->in($this->tattooSpecialties)->create(['name' => ['pt_PT' => 'Cobertura', 'pt_BR' => 'Cobertura']])->id,
        ]);
        $studio = Profile::factory()->ofType('studio')->visibleIn($this->lisbon)->create();
        Association::factory()->between($piercer, $studio)->active()->create();

        $this->get($studio->publicUrl())
            ->assertOk()
            ->assertSee('Microdermal')
            ->assertDontSee('Cobertura');
    }

    public function test_studios_cannot_add_a_second_role(): void
    {
        $studio = Profile::factory()->ofType('studio')->in($this->lisbon)->create();

        $studio->setSecondaryType('tattoo_artist');

        $this->assertNull($studio->refresh()->secondary_type);
    }
}
