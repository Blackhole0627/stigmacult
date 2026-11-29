<?php

namespace App\Http\Controllers;

use App\Models\LegalPage;
use App\Support\Seo;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Terms, privacy policy and legal information, as written in the admin.
 * A page without text does not exist publicly yet.
 */
class LegalPageController
{
    public function __invoke(string $locale, string $page): View
    {
        $legalPage = LegalPage::query()->where('slug', $page)->firstOrFail();
        abort_unless($legalPage->hasContent(), 404);

        // The renderer sanitises the editor HTML before it reaches the page.
        $body = RichContentRenderer::make($legalPage->label(attribute: 'body'))->toHtml();

        return view('legal', [
            'page' => $legalPage,
            'body' => $body,
            'seo' => Seo::make(
                title: $legalPage->label(attribute: 'title'),
                description: Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($body))), 155),
                canonical: $legalPage->url(),
            )->alternatesFor(fn (string $url, string $loc) => $legalPage->url($loc)),
        ]);
    }
}
