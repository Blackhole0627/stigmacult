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
        $body = self::localiseLinks(RichContentRenderer::make($legalPage->label(attribute: 'body'))->toHtml(), $locale);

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

    /**
     * Internal links in the texts are written with any language prefix (e.g. /pt-pt/legal/privacidade,
     * or the full site address); they open in the language the visitor is reading.
     */
    public static function localiseLinks(string $html, string $locale): string
    {
        $prefixes = implode('|', array_map(fn (array $l) => preg_quote($l['url'], '#'), config('stigmacult.locales')));
        $site = '(?:'.preg_quote(rtrim(config('app.url'), '/'), '#').'|https?://(?:www\.)?stigmacult\.com)?';

        return preg_replace('#href="'.$site.'/(?:'.$prefixes.')/#', 'href="/'.$locale.'/', $html);
    }
}
