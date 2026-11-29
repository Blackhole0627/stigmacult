<?php

namespace Tests\Feature;

use App\Filament\Resources\LegalPages\Pages\EditLegalPage;
use App\Livewire\Onboarding;
use App\Models\LegalPage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Terms, privacy and legal information: written in the admin, public only once
 * they have text, linked from the footer and from the signup checkbox.
 */
class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        URL::defaults(['locale' => 'pt-br']);
        // Serialize like the real cache does, so cached values must survive a round trip.
        config(['cache.stores.array.serialize' => true]);
        app('cache')->forgetDriver('array');
    }

    private function page(string $key): LegalPage
    {
        return LegalPage::query()->where('key', $key)->firstOrFail();
    }

    public function test_the_three_pages_exist_empty_and_stay_hidden_until_they_have_text(): void
    {
        $this->assertSame(['terms', 'privacy', 'legal'], LegalPage::query()->ordered()->pluck('key')->all());

        $this->get('/pt-br/legal/termos')->assertNotFound();
        $this->get('/pt-br')->assertOk()->assertDontSee('/pt-br/legal/termos')->assertSee('Livro de Reclamações');
        Livewire::test(Onboarding::class)->assertSee('Aceito os termos de uso e a política de privacidade.');
    }

    public function test_a_page_with_text_is_public_linked_and_sanitised(): void
    {
        $this->page('terms')->update(['body' => ['pt_BR' => '<h2>Uso da plataforma</h2><p>Regras do site.</p><script>alert(1)</script>']]);

        $this->get('/pt-br/legal/termos')
            ->assertOk()
            ->assertSee('Termos e condições')
            ->assertSee('Uso da plataforma')
            ->assertDontSee('alert(1)', false);

        // Only Brazilian text yet: the Portuguese page shows it too.
        $this->get('/pt-pt/legal/termos')->assertOk()->assertSee('Regras do site.');

        $this->get('/pt-br')->assertSee(route('legal', ['page' => 'termos']));
        Livewire::test(Onboarding::class)
            ->assertSeeHtml('href="'.route('legal', ['page' => 'termos']).'"')
            ->assertSee('política de privacidade');
    }

    public function test_the_admin_writes_the_text(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $privacy = $this->page('privacy');

        $this->actingAs($admin)->get('/admin/legal-pages')->assertOk()->assertSee('Política de privacidade');

        Livewire::actingAs($admin)
            ->test(EditLegalPage::class, ['record' => $privacy->getRouteKey()])
            ->fillForm(['body.pt_BR' => '<p>Tratamos os seus dados com cuidado.</p>'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($privacy->refresh()->hasContent());
        $this->get('/pt-br/legal/privacidade')->assertOk()->assertSee('Tratamos os seus dados com cuidado.');
        $this->get('/pt-br')->assertSee(route('legal', ['page' => 'privacidade']));
    }
}
