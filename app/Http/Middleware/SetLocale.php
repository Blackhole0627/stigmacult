<?php

namespace App\Http\Middleware;

use App\Support\Locales;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sets the language for every web request.
 * Routes with a {locale} prefix use it (and 404 on a disabled language);
 * other routes (login, Livewire updates) use the remembered language.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $prefix = $request->route()?->parameter('locale');

        if (is_string($prefix)) {
            $locale = Locales::fromUrl($prefix);
            abort_unless($locale, 404);
            session(['locale' => $locale]);
        } else {
            $locale = Locales::preferred($request);
        }

        app()->setLocale($locale);
        URL::defaults(['locale' => Locales::url($locale)]);

        if ($request->user() && $request->user()->locale !== $locale && is_string($prefix)) {
            $request->user()->forceFill(['locale' => $locale])->saveQuietly();
        }

        return $next($request);
    }
}
