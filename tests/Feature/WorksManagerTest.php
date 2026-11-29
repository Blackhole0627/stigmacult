<?php

namespace Tests\Feature;

use App\Livewire\WorksManager;
use App\Models\Location;
use App\Models\Profile;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Portfolio and available projects: separate areas with their own statuses,
 * and a finished project moves to the portfolio keeping its history.
 */
class WorksManagerTest extends TestCase
{
    use RefreshDatabase;

    private Profile $profile;

    protected function setUp(): void
    {
        parent::setUp();
        URL::defaults(['locale' => 'pt-pt']);
        Storage::fake('public');

        $country = Location::factory()->country('PT')->create();
        $city = Location::factory()->cityIn(Location::factory()->region($country)->create())->create();
        $this->profile = Profile::factory()->visibleIn($city)->create();
    }

    private function manager(string $kind = 'portfolio')
    {
        return Livewire::actingAs($this->profile->user)
            ->withQueryParams(['aba' => $kind])
            ->test(WorksManager::class, ['locale' => 'pt-pt', 'profile' => $this->profile]);
    }

    public function test_the_owner_adds_a_portfolio_piece_with_photos(): void
    {
        $this->manager()
            ->call('create')
            ->set('title', 'Peónias fine line')
            ->set('picked', [UploadedFile::fake()->image('a.jpg', 1200, 1500), UploadedFile::fake()->image('b.png', 800, 800)])
            ->call('save')
            ->assertHasNoErrors();

        $work = $this->profile->works()->firstOrFail();
        $this->assertSame('portfolio', $work->kind);
        $this->assertSame('published', $work->status);
        $this->assertCount(2, $work->images);
        Storage::disk('public')->assertExists([$work->images[0]->path, $work->images[0]->thumb_path]);
        $this->assertStringEndsWith('.webp', $work->images[0]->path);
    }

    public function test_a_piece_needs_a_photo_and_a_title(): void
    {
        $this->manager()
            ->call('create')
            ->call('save')
            ->assertHasErrors('title')
            ->set('title', 'No photo')
            ->call('save')
            ->assertHasErrors('uploads');

        $this->assertSame(0, Work::count());
    }

    public function test_photos_per_piece_are_limited(): void
    {
        config(['stigmacult.works.max_images' => 2]);
        $files = [UploadedFile::fake()->image('1.jpg'), UploadedFile::fake()->image('2.jpg'), UploadedFile::fake()->image('3.jpg')];

        $this->manager()
            ->call('create')
            ->set('title', 'Too many')
            ->set('picked', $files)
            ->call('save')
            ->assertHasErrors('uploads');
    }

    public function test_a_project_keeps_its_price_in_the_profile_currency_and_moves_to_the_portfolio(): void
    {
        $this->manager('project')
            ->call('create')
            ->set('title', 'Flash botânico')
            ->set('price', '150')
            ->set('picked', [UploadedFile::fake()->image('flash.jpg')])
            ->call('save')
            ->assertHasNoErrors();

        $project = $this->profile->works()->projects()->firstOrFail();
        $this->assertSame('available', $project->status);
        $this->assertSame('150.00', $project->price);
        $this->assertSame('EUR', $project->currency);

        $this->manager('project')->call('convert', $project->id)->assertHasNoErrors();

        $project->refresh();
        $piece = $this->profile->works()->portfolio()->firstOrFail();
        $this->assertSame('completed', $project->status);
        $this->assertNotNull($project->completed_at);
        $this->assertSame($project->id, $piece->source_work_id);
        $this->assertSame('Flash botânico', $piece->title);
        $this->assertCount(1, $piece->images);
        $this->assertNotSame($project->images[0]->path, $piece->images[0]->path);
    }

    public function test_the_public_profile_shows_only_public_pieces_and_projects(): void
    {
        Work::factory()->for($this->profile)->withImage()->create(['title' => 'Visible piece']);
        Work::factory()->for($this->profile)->withImage()->hidden()->create(['title' => 'Hidden piece']);
        Work::factory()->for($this->profile)->withImage()->project('reserved')->create(['title' => 'Reserved flash']);
        Work::factory()->for($this->profile)->withImage()->project('completed')->create(['title' => 'Done flash']);

        $this->get($this->profile->publicUrl('pt_PT'))
            ->assertOk()
            ->assertSee('Visible piece')
            ->assertSee('Reserved flash')
            ->assertSee('Reservado')
            ->assertDontSee('Hidden piece')
            ->assertDontSee('Done flash');
    }

    public function test_the_portfolio_is_limited_by_photos_across_all_pieces(): void
    {
        config(['stigmacult.works.max_portfolio_images' => 3]);

        $this->manager()
            ->call('create')
            ->set('title', 'First')
            ->set('picked', [UploadedFile::fake()->image('1.jpg'), UploadedFile::fake()->image('2.jpg')])
            ->call('save')
            ->assertHasNoErrors()
            ->call('create')
            ->set('title', 'Second')
            ->set('picked', [UploadedFile::fake()->image('3.jpg'), UploadedFile::fake()->image('4.jpg')])
            ->call('save')
            ->assertHasErrors('uploads');

        $this->assertSame(1, $this->profile->works()->count());
    }

    public function test_studios_have_a_space_gallery_instead_of_projects(): void
    {
        $this->profile->update(['type' => 'studio']);

        $this->manager('project')->assertSet('kind', 'portfolio');

        $this->manager('space')
            ->assertSet('kind', 'space')
            ->call('create')
            ->set('title', 'Recepção')
            ->set('picked', [UploadedFile::fake()->image('room.jpg')])
            ->call('save')
            ->assertHasNoErrors();

        $space = $this->profile->works()->firstOrFail();
        $this->assertSame('space', $space->kind);
        $this->assertSame('published', $space->status);

        $this->get($this->profile->fresh()->publicUrl('pt_PT'))
            ->assertOk()
            ->assertSee('O espaço')
            ->assertSee('Recepção');
    }

    public function test_another_user_cannot_manage_the_works(): void
    {
        Livewire::actingAs(User::factory()->create())
            ->test(WorksManager::class, ['locale' => 'pt-pt', 'profile' => $this->profile])
            ->assertForbidden();
    }

    public function test_pieces_of_another_profile_cannot_be_touched(): void
    {
        $foreign = Work::factory()->withImage()->create();

        $this->manager()->call('delete', $foreign->id)->assertNotFound();
        $this->assertModelExists($foreign);
    }
}
