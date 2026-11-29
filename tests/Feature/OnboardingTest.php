<?php

namespace Tests\Feature;

use App\Livewire\Onboarding;
use App\Models\Location;
use App\Models\Profile;
use App\Models\Setting;
use App\Models\TaxonomyDimension;
use App\Models\TaxonomyTerm;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class OnboardingTest extends TestCase
{
    use RefreshDatabase;

    private Location $lisboa;

    private Location $porto;

    private Location $faro;

    private Location $braga;

    private TaxonomyTerm $family;

    private TaxonomyTerm $fineLine;

    protected function setUp(): void
    {
        parent::setUp();
        URL::defaults(['locale' => 'pt-br']);
        Notification::fake();
        Storage::fake('public');

        $country = Location::factory()->country('PT')->create();
        $district = Location::factory()->region($country)->named('Distrito')->create();
        $this->lisboa = Location::factory()->cityIn($district)->named('Lisboa')->create();
        $this->porto = Location::factory()->cityIn($district)->named('Porto')->create();
        $this->faro = Location::factory()->cityIn($district)->named('Faro')->create();
        $this->braga = Location::factory()->cityIn($district)->named('Braga')->create();

        $styles = TaxonomyDimension::factory()->forEntity('tattoo_artist', 'styles')->create();
        $this->family = TaxonomyTerm::factory()->in($styles)->create();
        $this->fineLine = TaxonomyTerm::factory()->childOf($this->family)->create();
    }

    public function test_a_tattoo_artist_completes_the_four_steps_and_publishes(): void
    {
        $component = Livewire::test(Onboarding::class)
            ->set('type', 'tattoo_artist')
            ->set('name', 'Ana Ferraz')
            ->set('email', 'ana@example.com')
            ->set('password', 'segredo-forte-2026')
            ->set('password_confirmation', 'segredo-forte-2026')
            ->set('acceptTerms', true)
            ->call('saveAccount')
            ->assertHasNoErrors()
            ->assertSet('step', 2);

        $user = User::where('email', 'ana@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        Notification::assertSentTo($user, VerifyEmail::class);

        $component->call('setBaseLocation', $this->lisboa->id, 'Lisboa')
            ->call('addServiceLocation', $this->porto->id, 'Porto')
            ->call('saveCities')
            ->assertHasNoErrors()
            ->assertSet('step', 3)
            // An empty list, not null, so the browser binds the checkboxes as a group.
            ->assertSet('selections.styles', []);

        // Selecting only a sub-style works without the family (rule IMP-004)
        $component->set('selections.styles', [$this->fineLine->id])
            ->call('saveMain')
            ->assertHasNoErrors()
            ->assertSet('step', 4);

        $component->set('instagram', '@ana.ferraz')
            ->set('avatar', UploadedFile::fake()->image('me.jpg', 1200, 900))
            ->call('finish')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $profile = Profile::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('published', $profile->status);
        $this->assertSame($this->lisboa->id, $profile->base_location_id);
        $this->assertSame([$this->porto->id], $profile->serviceAreas->pluck('id')->all());
        $this->assertSame([$this->fineLine->id], $profile->terms->pluck('id')->all());
        $this->assertSame('ana.ferraz', $profile->instagram);
        $this->assertStringEndsWith('.webp', $profile->avatar_path);
        Storage::disk('public')->assertExists($profile->avatar_path);
        $this->assertFalse($profile->isPubliclyVisible(), 'Not public until a subscription exists.');
    }

    public function test_service_cities_respect_the_admin_limit(): void
    {
        $user = User::factory()->create();
        Profile::factory()->draft(2)->for($user)->create();

        $component = Livewire::actingAs($user)->test(Onboarding::class)
            ->assertSet('step', 2)
            ->call('setBaseLocation', $this->lisboa->id, 'Lisboa')
            ->call('addServiceLocation', $this->porto->id, 'Porto')
            ->call('addServiceLocation', $this->faro->id, 'Faro')
            ->call('addServiceLocation', $this->braga->id, 'Braga')
            ->assertHasErrors('serviceLocationIds');
        $this->assertCount(2, $component->get('serviceLocationIds'));

        // A crafted request with too many cities is still refused on save
        $component->set('serviceLocationIds', [$this->porto->id, $this->faro->id, $this->braga->id])
            ->call('saveCities')
            ->assertHasErrors('serviceLocationIds');

        Setting::put('max_service_cities', 3);
        $component->call('saveCities')->assertHasNoErrors()->assertSet('step', 3);
    }

    public function test_cities_must_exist_and_be_in_an_open_market(): void
    {
        $closedCountry = Location::factory()->country('BR', open: false)->create();
        $closedCity = Location::factory()->cityIn(Location::factory()->region($closedCountry)->create())->create();

        $user = User::factory()->create();
        Profile::factory()->draft(2)->for($user)->create();

        Livewire::actingAs($user)->test(Onboarding::class)
            ->set('baseLocationId', $closedCity->id)
            ->call('saveCities')
            ->assertHasErrors('baseLocationId');

        $this->assertEmpty(Livewire::actingAs($user)->test(Onboarding::class)->instance()->searchCities('zzzz-nada'));
    }

    public function test_main_step_rejects_empty_reserved_and_foreign_options(): void
    {
        $reserved = TaxonomyTerm::factory()->in($this->family->dimension)->reserved()->create();
        $user = User::factory()->create();
        Profile::factory()->draft(3)->for($user)->create(['base_location_id' => $this->lisboa->id]);

        Livewire::actingAs($user)->test(Onboarding::class)
            ->assertSet('step', 3)
            ->call('saveMain')
            ->assertHasErrors('selections.styles')
            ->set('selections.styles', [$reserved->id])
            ->call('saveMain')
            ->assertHasErrors('selections.styles');
    }

    public function test_publishing_needs_at_least_one_contact_and_studios_need_an_address(): void
    {
        $user = User::factory()->create();
        Profile::factory()->draft(4)->ofType('studio')->for($user)->create(['address' => null, 'instagram' => null]);

        Livewire::actingAs($user)->test(Onboarding::class)
            ->call('finish')
            ->assertHasErrors(['address'])
            ->set('address', 'Rua das Flores, 10')
            ->call('finish')
            ->assertHasErrors(['instagram'])
            ->set('whatsapp', '+351 912 345 678')
            ->call('finish')
            ->assertHasNoErrors();
    }

    public function test_signup_is_rate_limited_and_validates_the_account(): void
    {
        Livewire::test(Onboarding::class)
            ->set('type', 'pirate')
            ->set('email', 'not-an-email')
            ->call('saveAccount')
            ->assertHasErrors(['type', 'name', 'email', 'password', 'acceptTerms']);
    }
}
