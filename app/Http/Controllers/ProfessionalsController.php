<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Support\Seo;
use Illuminate\View\View;

/**
 * "Sou profissional": presents the platform to tattoo artists, body piercers and studios
 * (benefits, how it works, plans) and leads to the signup.
 */
class ProfessionalsController
{
    public function __invoke(): View
    {
        $country = array_search(app()->getLocale(), config('stigmacult.country_locale'), true) ?: null;

        // The annual plan of the visitor's market (or its longest one), so the price follows what the admin sets.
        $plan = Plan::query()->forCountry($country)->reorder()->orderByDesc('months')->first();

        return view('professionals', [
            'plan' => $plan,
            'limits' => config('stigmacult.works'),
            'seo' => Seo::make(
                title: __('For professionals'),
                description: __('Tattoo artists, body piercers and studios: be found by people searching for your style and city. Results never depend on what you pay.'),
            )->alternatesFor(fn (string $url) => url('/'.$url.'/profissionais')),
        ]);
    }
}
