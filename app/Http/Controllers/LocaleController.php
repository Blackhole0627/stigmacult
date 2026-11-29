<?php

namespace App\Http\Controllers;

use App\Support\Locales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Language switcher: remembers the choice and goes to the same page in the new language. */
class LocaleController
{
    public function __invoke(Request $request, string $code): RedirectResponse
    {
        $locale = Locales::fromUrl($code);
        abort_unless($locale, 404);

        session(['locale' => $locale]);
        $request->user()?->forceFill(['locale' => $locale])->saveQuietly();

        $back = (string) $request->query('to', '');
        if (str_starts_with($back, '/') && ! str_starts_with($back, '//')) {
            $parts = explode('/', ltrim($back, '/'), 2);
            if (Locales::fromUrl($parts[0] ?? '')) {
                return redirect('/'.$code.'/'.($parts[1] ?? ''));
            }

            return redirect($back);
        }

        return redirect('/'.$code);
    }
}
