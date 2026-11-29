<?php

namespace Tests\Feature;

use App\Models\Association;
use App\Models\Profile;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admins_can_open_the_admin_panel(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();

        $admin = User::factory()->create(['is_admin' => true]);
        foreach (['/admin', '/admin/taxonomy-terms', '/admin/locations', '/admin/profiles', '/admin/subscriptions', '/admin/users', '/admin/settings', '/admin/taxonomy-dimensions', '/admin/works', '/admin/plans', '/admin/plans/create', '/admin/backups', '/admin/legal-pages'] as $page) {
            $this->actingAs($admin)->get($page)->assertOk();
        }
    }

    public function test_the_admin_sees_a_profile_with_its_works_and_links(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $studio = Profile::factory()->ofType('studio')->create();
        Association::factory()->between(Profile::factory()->create(), $studio)->active()->create();
        $work = Work::factory()->for($studio)->withImage()->create();

        $this->actingAs($admin)->get('/admin/profiles/'.$studio->id.'/edit')->assertOk()->assertSee('Vínculos');
        $this->actingAs($admin)->get('/admin/works/'.$work->id.'/edit')->assertOk();
    }

    public function test_robots_blocks_everything_outside_production(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');
        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function test_the_home_redirects_to_the_visitor_language(): void
    {
        $this->get('/', ['Accept-Language' => 'pt-PT,pt;q=0.9'])->assertRedirect('/pt-pt');
        $this->get('/', ['Accept-Language' => 'pt-BR'])->assertRedirect('/pt-br');
        $this->get('/pt-br')->assertOk();
    }
}
