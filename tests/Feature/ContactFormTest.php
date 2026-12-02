<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings;
use App\Livewire\Contact;
use App\Mail\ContactMessage;
use App\Models\Setting;
use App\Models\User;
use App\Support\Countries;
use App\Support\DirectoryUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Contact form: the chosen subject goes into the email title, the sender is the Reply-To,
 * and the destination address comes from the admin settings.
 */
class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        URL::defaults(['locale' => 'pt-br']);
        Mail::fake();
    }

    private function filledForm(): Testable
    {
        return Livewire::test(Contact::class)
            ->set('name', 'Maria Silva')
            ->set('email', 'maria@example.com')
            ->set('country', 'PT')
            ->set('userType', 'tattoo_artist')
            ->set('subject', 'technical')
            ->set('message', 'Não consigo enviar fotos para o portfólio.');
    }

    public function test_the_page_shows_the_form_and_the_footer_links_instagram_and_contact(): void
    {
        $page = $this->get('/pt-br/contato')
            ->assertOk()
            ->assertSee('Nome completo')
            ->assertSee('Tatuador e Body Piercer')
            ->assertSee('Direitos autorais e de imagem')
            ->assertSee('Enviar mensagem')
            ->assertSeeHtml('href="https://www.instagram.com/stigmacult.official/" target="_blank"')
            ->assertSeeHtml('href="'.route('contact').'"');

        // The directories are no longer in the top menu, only in the footer.
        $this->assertSame(1, substr_count($page->getContent(), 'href="'.DirectoryUrl::make('studio').'"'));
    }

    public function test_a_message_is_emailed_with_the_subject_in_the_title_and_the_attachment(): void
    {
        $this->filledForm()
            ->set('attachment', UploadedFile::fake()->create('erro.pdf', 200, 'application/pdf'))
            ->call('send')
            ->assertHasNoErrors()
            ->assertSet('sent', true)
            ->assertSee('Mensagem enviada');

        Mail::assertSent(ContactMessage::class, function (ContactMessage $mail): bool {
            return $mail->hasTo('contato@stigmacult.com')
                && $mail->hasReplyTo('maria@example.com')
                && $mail->hasSubject('[Contato] Problemas técnicos · Maria Silva')
                && $mail->attachments()[0]->as === 'erro.pdf';
        });
    }

    public function test_the_email_lists_every_field_in_portuguese(): void
    {
        $html = (new ContactMessage([
            'name' => 'Maria Silva', 'email' => 'maria@example.com', 'country' => 'PT', 'userType' => 'partner',
            'subject' => 'press', 'message' => "Olá,\nsomos uma revista.", 'locale' => 'pt_PT',
        ]))->render();

        foreach (['Imprensa e comunicação', 'Maria Silva', 'maria@example.com', 'Portugal', 'Empresa / Parceiro', 'Português (Portugal)', 'somos uma revista.'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
    }

    public function test_every_country_is_listed_in_each_language_with_the_launch_markets_first(): void
    {
        $brazilian = Countries::options('pt_BR');
        $portuguese = Countries::options('pt_PT');

        $this->assertGreaterThan(240, count($portuguese));
        $this->assertEqualsCanonicalizing(array_keys($brazilian), array_keys($portuguese));
        $this->assertSame(['BR', 'PT'], array_slice(array_keys($portuguese), 0, 2));
        $this->assertSame(['Irã', 'Irão'], [$brazilian['IR'], $portuguese['IR']]);
    }

    public function test_the_address_set_in_the_admin_receives_the_messages(): void
    {
        Setting::put('contact_email', 'equipe@stigmacult.com');

        $this->filledForm()->call('send')->assertHasNoErrors();

        Mail::assertSent(ContactMessage::class, fn (ContactMessage $mail): bool => $mail->hasTo('equipe@stigmacult.com'));
    }

    public function test_the_admin_changes_the_receiving_address_in_the_settings(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        Livewire::test(Settings::class)
            ->assertSet('data.contact_email', 'contato@stigmacult.com')
            ->set('data.contact_email', 'equipe@stigmacult.com')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('equipe@stigmacult.com', Setting::get('contact_email'));
    }

    public function test_every_field_except_the_attachment_is_required(): void
    {
        Livewire::test(Contact::class)
            ->set('country', '')
            ->call('send')
            ->assertHasErrors(['name' => 'required', 'email' => 'required', 'country' => 'required', 'userType' => 'required', 'subject' => 'required', 'message' => 'required'])
            ->assertHasNoErrors('attachment');

        $this->filledForm()->set('subject', 'anything')->call('send')->assertHasErrors(['subject']);

        Mail::assertNothingSent();
    }

    public function test_a_report_link_opens_with_the_subject_and_needs_the_good_faith_statement(): void
    {
        $this->get('/pt-br/contato?assunto=report')->assertOk()
            ->assertSee('Declaro de boa-fé que as informações desta denúncia são exatas e completas.');
        Livewire::withQueryParams(['assunto' => 'report'])->test(Contact::class)->assertSet('subject', 'report');
        Livewire::withQueryParams(['assunto' => 'hacking'])->test(Contact::class)->assertSet('subject', '');

        $this->filledForm()->set('subject', 'report')->call('send')->assertHasErrors(['goodFaith' => 'accepted_if']);
        Mail::assertNothingSent();

        $this->filledForm()->set('subject', 'report')->set('goodFaith', true)->call('send')->assertHasNoErrors();
        Mail::assertSent(ContactMessage::class, fn (ContactMessage $mail): bool => $mail->hasSubject('[Contato] Denúncia de perfil ou conteúdo · Maria Silva'));
    }

    public function test_bots_and_floods_are_not_emailed(): void
    {
        $this->filledForm()->set('website', 'http://spam.example')->call('send')->assertSet('sent', true);
        Mail::assertNothingSent();

        for ($i = 0; $i < config('stigmacult.contact.max_per_hour'); $i++) {
            $this->filledForm()->call('send')->assertHasNoErrors();
        }
        $this->filledForm()->call('send')->assertHasErrors(['message']);

        Mail::assertSentCount(config('stigmacult.contact.max_per_hour'));
    }
}
