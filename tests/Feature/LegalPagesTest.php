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

    public function test_the_pages_exist_empty_and_stay_hidden_until_they_have_text(): void
    {
        $this->assertSame(['terms', 'privacy', 'legal', 'cookies', 'membership', 'authorship'], LegalPage::query()->ordered()->pluck('key')->all());

        $this->get('/pt-br/legal/termos')->assertNotFound();
        $this->get('/pt-br/legal/contrato-de-adesao')->assertNotFound();
        $this->get('/pt-br')->assertOk()->assertDontSee('/pt-br/legal/termos')->assertSee('Livro de Reclamações');
        Livewire::test(Onboarding::class)
            ->assertSee('Declaro que li e aceito o Contrato de Adesão Profissional, os Termos e Condições de Uso e a Declaração de Autoria e Responsabilidade do STIGMACULT.')
            ->assertSee('Saiba como tratamos seus dados na Política de Privacidade.');
    }

    public function test_signup_records_when_and_which_version_of_the_documents_was_accepted(): void
    {
        $this->page('membership')->update(['body' => ['pt_PT' => '<p>Contrato.</p>']]);
        $this->page('authorship')->update(['body' => ['pt_PT' => '<p>Declaração.</p>']]);
        $this->freezeSecond();

        Livewire::test(Onboarding::class)
            ->assertSeeHtml('href="'.route('legal', ['page' => 'contrato-de-adesao']).'"')
            ->assertSeeHtml('href="'.route('legal', ['page' => 'declaracao-de-autoria']).'"')
            ->set('type', 'tattoo_artist')
            ->set('name', 'Ana Tattoo')
            ->set('email', 'ana@example.com')
            ->set('password', 'segredo-forte-2026')
            ->set('password_confirmation', 'segredo-forte-2026')
            ->set('acceptTerms', true)
            ->call('saveAccount')
            ->assertHasNoErrors();

        $user = User::query()->where('email', 'ana@example.com')->sole();
        $this->assertEquals(now(), $user->legal_accepted_at);
        $this->assertSame([
            'membership' => $this->page('membership')->updated_at->toIso8601String(),
            'authorship' => $this->page('authorship')->updated_at->toIso8601String(),
        ], $user->legal_versions);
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
            ->assertSee('Política de Privacidade');
    }

    public function test_links_between_the_texts_open_in_the_language_being_read(): void
    {
        $this->page('terms')->update(['body' => ['pt_PT' => '<p>Ver a <a href="/pt-pt/legal/privacidade">Política de Privacidade</a>, o <a href="https://stigmacult.com/pt-pt/contato?assunto=report">formulário</a> e <a href="https://example.com/pt-pt/x">outro site</a>.</p>']]);

        $this->get('/pt-br/legal/termos')->assertOk()
            ->assertSeeHtml('href="/pt-br/legal/privacidade"')
            ->assertSeeHtml('href="/pt-br/contato?assunto&#61;report"')
            ->assertSeeHtml('href="https://example.com/pt-pt/x"');
        $this->get('/pt-pt/legal/termos')->assertSeeHtml('href="/pt-pt/legal/privacidade"');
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
