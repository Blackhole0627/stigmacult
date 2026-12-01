<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\LegalPageController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PlaceSearchController;
use App\Http\Controllers\ProfessionalsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\StripeWebhookController;
use App\Livewire\AssociationsManager;
use App\Livewire\BillingManager;
use App\Livewire\Contact;
use App\Livewire\Dashboard;
use App\Livewire\Directory;
use App\Livewire\Onboarding;
use App\Livewire\ProfileEditor;
use App\Livewire\WorksManager;
use App\Support\DirectoryUrl;
use App\Support\Locales;
use Illuminate\Support\Facades\Route;

// "/" goes to the visitor's language: pt-br, pt-pt, ...
Route::get('/', fn () => redirect('/'.Locales::url(Locales::preferred()), 302))->name('root');

Route::get('/robots.txt', [SeoController::class, 'robots']);
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');

Route::get('/idioma/{code}', LocaleController::class)->name('locale.switch');

Route::get('/lugares', PlaceSearchController::class)->middleware('throttle:60,1')->name('places.search');

// Signed Stripe events (CSRF is skipped for this path in bootstrap/app.php).
Route::post('/stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');

// After login Fortify sends users here; this forwards to the panel in their language.
Route::get('/painel', fn () => redirect()->route('dashboard'))->middleware('auth');

$localePattern = implode('|', array_map(fn ($l) => preg_quote($l['url'], '/'), config('stigmacult.locales')));

Route::prefix('{locale}')->where(['locale' => $localePattern])->group(function () {
    Route::get('/', HomeController::class)->name('home');

    // Signup wizard (4 steps). Step 1 creates the account, so guests can open it.
    Route::get('/criar-perfil', Onboarding::class)->name('onboarding');

    // "Sou profissional": what the platform offers to artists, piercers and studios.
    Route::get('/profissionais', ProfessionalsController::class)->name('professionals');

    Route::get('/contato', Contact::class)->name('contact');

    Route::middleware(['auth'])->group(function () {
        Route::get('/painel', Dashboard::class)->name('dashboard');
        Route::get('/painel/perfil/{profile}', ProfileEditor::class)->name('profiles.edit');
        Route::get('/painel/perfil/{profile}/trabalhos', WorksManager::class)->name('profiles.works');
        Route::get('/painel/perfil/{profile}/vinculos', AssociationsManager::class)->name('profiles.links');
        Route::get('/painel/perfil/{profile}/assinatura', BillingManager::class)->name('profiles.billing');
    });

    // Terms, privacy policy and legal information (written in the admin). Before the profile route, which also has two segments.
    Route::get('/legal/{page}', LegalPageController::class)->where(['page' => '[a-z0-9-]+'])->name('legal');

    // Directory and SEO landing pages, e.g. /pt-br/tatuadores/brasil/sao-paulo/sao-paulo/fine-line
    Route::get('/{directory}/{path?}', Directory::class)
        ->where(['directory' => DirectoryUrl::pluralPattern(), 'path' => '[a-z0-9\-/]*'])
        ->name('directory');

    // Public profile, e.g. /pt-pt/tatuador/joana-silva or /en/tattoo-artist/joana-silva
    Route::get('/{type}/{slug}', [ProfileController::class, 'show'])
        ->where(['slug' => '[a-z0-9-]+'])
        ->name('profiles.show');
});
