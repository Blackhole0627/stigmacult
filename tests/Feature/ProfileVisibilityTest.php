<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Client rule: only profiles with an active subscription are public.
 * Spreadsheet rule V4-020: only in markets opened by the admin.
 */
class ProfileVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private Location $city;

    protected function setUp(): void
    {
        parent::setUp();
        $country = Location::factory()->country('PT')->create();
        $district = Location::factory()->region($country)->named('Lisboa')->create();
        $this->city = Location::factory()->cityIn($district)->named('Lisboa')->create();
    }

    public function test_a_published_profile_with_an_active_subscription_is_public_with_seo_tags(): void
    {
        $profile = Profile::factory()->visibleIn($this->city)->create(['name' => 'Ana Ferraz']);

        $this->get('/pt-pt/tatuador/'.$profile->slug)
            ->assertOk()
            ->assertSee('Ana Ferraz')
            ->assertSee('<meta name="robots" content="index, follow">', false)
            ->assertSee('hreflang="pt-BR"', false)
            ->assertSee('application/ld+json', false);

        $this->assertSame(1, Profile::publiclyVisible()->count());
    }

    public function test_a_profile_without_subscription_is_not_public(): void
    {
        $profile = Profile::factory()->in($this->city)->create();

        $this->get('/pt-pt/tatuador/'.$profile->slug)->assertNotFound();
    }

    public function test_an_expired_subscription_hides_the_profile_after_the_tolerance_days_but_keeps_it(): void
    {
        $profile = Profile::factory()->visibleIn($this->city)->create();
        $profile->subscriptions()->update(['ends_at' => now()->subDays(6)]);
        $this->get('/pt-pt/tatuador/'.$profile->slug)->assertOk();

        $profile->subscriptions()->update(['ends_at' => now()->subDays(7)->subMinute()]);
        $this->get('/pt-pt/tatuador/'.$profile->slug)->assertNotFound();
        $this->assertModelExists($profile);
    }

    public function test_drafts_suspended_profiles_and_closed_markets_are_not_public(): void
    {
        $draft = Profile::factory()->draft()->visibleIn($this->city)->create();
        $suspended = Profile::factory()->visibleIn($this->city)->create(['status' => 'suspended']);
        $open = Profile::factory()->visibleIn($this->city)->create();

        $this->get('/pt-pt/tatuador/'.$draft->slug)->assertNotFound();
        $this->get('/pt-pt/tatuador/'.$suspended->slug)->assertNotFound();
        $this->get('/pt-pt/tatuador/'.$open->slug)->assertOk();

        $this->city->parent->parent->update(['is_open' => false]);
        $this->get('/pt-pt/tatuador/'.$open->slug)->assertNotFound();
    }

    public function test_the_owner_can_preview_a_hidden_profile_and_it_is_noindex(): void
    {
        $profile = Profile::factory()->in($this->city)->create();

        $this->actingAs($profile->user)
            ->get('/pt-pt/tatuador/'.$profile->slug)
            ->assertOk()
            ->assertSee('noindex, nofollow');

        $this->actingAs(User::factory()->create())
            ->get('/pt-pt/tatuador/'.$profile->slug)
            ->assertNotFound();
    }

    public function test_the_url_segment_must_match_the_profile_type_and_language(): void
    {
        $profile = Profile::factory()->visibleIn($this->city)->create();

        $this->get('/pt-pt/estudio/'.$profile->slug)->assertNotFound();
        $this->get('/en/tattoo-artist/'.$profile->slug)->assertNotFound(); // English not enabled yet
    }
}
