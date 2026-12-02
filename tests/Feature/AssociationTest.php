<?php

namespace Tests\Feature;

use App\Livewire\AssociationsManager;
use App\Models\Association;
use App\Models\Location;
use App\Models\Profile;
use App\Notifications\AssociationAccepted;
use App\Notifications\AssociationRequested;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Professional <-> studio links: one side asks, the other confirms,
 * and only active links show on the public profiles.
 */
class AssociationTest extends TestCase
{
    use RefreshDatabase;

    private Profile $artist;

    private Profile $studio;

    protected function setUp(): void
    {
        parent::setUp();
        URL::defaults(['locale' => 'pt-pt']);

        $country = Location::factory()->country('PT')->create();
        $city = Location::factory()->cityIn(Location::factory()->region($country)->create())->create();
        $this->artist = Profile::factory()->visibleIn($city)->create(['name' => 'Ana Ferraz']);
        $this->studio = Profile::factory()->ofType('studio')->visibleIn($city)->create(['name' => 'Atelier Norte']);
    }

    public function test_an_artist_asks_and_the_studio_confirms(): void
    {
        Livewire::actingAs($this->artist->user)
            ->test(AssociationsManager::class, ['locale' => 'pt-pt', 'profile' => $this->artist])
            ->call('sendRequest', (string) $this->studio->id)
            ->assertHasNoErrors();

        $link = Association::query()->sole();
        $this->assertSame('pending', $link->status);
        $this->get($this->studio->publicUrl('pt_PT'))->assertDontSee('Ana Ferraz');

        Livewire::actingAs($this->studio->user)
            ->test(AssociationsManager::class, ['locale' => 'pt-pt', 'profile' => $this->studio])
            ->assertSee('Ana Ferraz')
            ->call('accept', $link->id);

        $this->assertSame('active', $link->fresh()->status);
        $this->get($this->studio->publicUrl('pt_PT'))->assertSee('Profissionais do estúdio')->assertSee('Ana Ferraz')->assertSee($this->artist->publicUrl('pt_PT'));
        $this->get($this->artist->publicUrl('pt_PT'))->assertSee('Trabalha em')->assertSee('Atelier Norte');
    }

    public function test_the_one_who_asked_cannot_confirm_their_own_request(): void
    {
        $link = Association::request($this->artist, $this->studio);

        Livewire::actingAs($this->artist->user)
            ->test(AssociationsManager::class, ['locale' => 'pt-pt', 'profile' => $this->artist])
            ->call('accept', $link->id)
            ->assertForbidden();

        $this->assertSame('pending', $link->fresh()->status);
    }

    public function test_only_studios_and_professionals_can_link_and_never_twice(): void
    {
        $otherStudio = Profile::factory()->ofType('studio')->create();

        try {
            Association::request($this->studio, $otherStudio);
            $this->fail('Two studios should not link.');
        } catch (ValidationException) {
        }

        Association::request($this->studio, $this->artist);
        $this->expectException(ValidationException::class);
        Association::request($this->artist, $this->studio);
    }

    public function test_either_side_can_end_a_link_and_the_history_is_kept(): void
    {
        $link = Association::factory()->between($this->artist, $this->studio)->active()->create();

        Livewire::actingAs($this->studio->user)
            ->test(AssociationsManager::class, ['locale' => 'pt-pt', 'profile' => $this->studio])
            ->call('end', $link->id);

        $this->assertSame('ended', $link->fresh()->status);
        $this->assertNotNull($link->fresh()->ended_at);
        $this->get($this->artist->publicUrl('pt_PT'))->assertDontSee('Atelier Norte');

        // A new request is possible after the link ended.
        $this->assertSame('pending', Association::request($this->artist, $this->studio)->status);
    }

    public function test_links_to_profiles_that_are_not_public_are_not_shown(): void
    {
        Association::factory()->between($this->artist, $this->studio)->active()->create();
        $this->studio->subscriptions()->update(['ends_at' => now()->subDays(8)]);

        $this->get($this->artist->publicUrl('pt_PT'))->assertOk()->assertDontSee('Atelier Norte');
    }

    public function test_both_sides_are_emailed_along_the_way(): void
    {
        Notification::fake();

        $link = Association::request($this->artist, $this->studio);
        Notification::assertSentTo($this->studio->user, AssociationRequested::class);
        Notification::assertNotSentTo($this->artist->user, AssociationRequested::class);

        $link->accept();
        Notification::assertSentTo($this->artist->user, AssociationAccepted::class);
    }
}
