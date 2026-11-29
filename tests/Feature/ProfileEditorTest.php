<?php

namespace Tests\Feature;

use App\Livewire\ProfileEditor;
use App\Models\Location;
use App\Models\Profile;
use App\Models\TaxonomyDimension;
use App\Models\TaxonomyTerm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileEditorTest extends TestCase
{
    use RefreshDatabase;

    private Profile $profile;

    private TaxonomyDimension $styles;

    private TaxonomyDimension $specialties;

    protected function setUp(): void
    {
        parent::setUp();
        URL::defaults(['locale' => 'pt-br']);

        $country = Location::factory()->country('PT')->create();
        $city = Location::factory()->cityIn(Location::factory()->region($country)->create())->create();

        $this->styles = TaxonomyDimension::factory()->forEntity('tattoo_artist', 'styles')->create();
        $this->specialties = TaxonomyDimension::factory()->forEntity('tattoo_artist', 'specialties', max: 3)->create();

        $this->profile = Profile::factory()->in($city)->create();
        $this->profile->terms()->attach(TaxonomyTerm::factory()->in($this->styles)->create());
    }

    public function test_tattoo_specialties_are_limited_to_three(): void
    {
        $four = TaxonomyTerm::factory()->in($this->specialties)->count(4)->create()->pluck('id')->all();

        $component = Livewire::actingAs($this->profile->user)
            ->test(ProfileEditor::class, ['locale' => 'pt-br', 'profile' => $this->profile])
            ->assertSet('selections.specialties', [])
            ->set('selections.specialties', $four)
            ->call('saveDetails')
            ->assertHasErrors('selections.specialties');

        $component->set('selections', ['specialties' => array_slice($four, 0, 3), 'styles' => $component->get('selections.styles')]);
        $component
            ->call('saveDetails')
            ->assertHasNoErrors();

        $this->assertSame(3, $this->profile->terms()->where('dimension_id', $this->specialties->id)->count());
        $this->assertSame(1, $this->profile->terms()->where('dimension_id', $this->styles->id)->count());
    }

    public function test_saving_updates_the_completeness(): void
    {
        $this->profile->update(['completeness' => 0]);

        Livewire::actingAs($this->profile->user)
            ->test(ProfileEditor::class, ['locale' => 'pt-br', 'profile' => $this->profile])
            ->set('bio', 'Tatuo há dez anos.')
            ->call('saveBasics')
            ->assertHasNoErrors()
            ->assertSet('saved', 'basics');

        $this->assertGreaterThan(0, $this->profile->fresh()->completeness);
    }

    public function test_the_full_address_is_optional_and_public_only_when_chosen(): void
    {
        $this->profile->forceFill(['instagram' => 'artist'])->save();
        $editor = Livewire::actingAs($this->profile->user)
            ->test(ProfileEditor::class, ['locale' => 'pt-br', 'profile' => $this->profile])
            ->set('address', 'Rua das Flores')
            ->set('address_number', '120')
            ->set('address_complement', 'Sala 3')
            ->set('address_neighbourhood', 'Cedofeita')
            ->set('postal_code', '4050-262')
            ->call('saveContact')
            ->assertHasNoErrors();

        $profile = $this->profile->fresh();
        $this->assertSame('Rua das Flores', $profile->address);
        $this->assertFalse($profile->address_public);
        $this->assertSame([], $profile->publicAddressLines());

        $editor->set('address_public', true)->call('saveContact')->assertHasNoErrors();

        $this->assertSame(['Rua das Flores, 120, Sala 3', 'Cedofeita · 4050-262'], $this->profile->fresh()->publicAddressLines());
    }

    public function test_another_user_cannot_edit_the_profile(): void
    {
        Livewire::actingAs(User::factory()->create())
            ->test(ProfileEditor::class, ['locale' => 'pt-br', 'profile' => $this->profile])
            ->assertForbidden();
    }
}
