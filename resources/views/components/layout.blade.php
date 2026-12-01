@props(['seo' => null, 'title' => null, 'bare' => false])
@php
    $seo ??= \App\Support\Seo::make($title ?? 'STIGMACULT')->noindex();
    $locale = app()->getLocale();
    $enabled = \App\Models\Setting::enabledLocales();
    $directoryTypes = array_keys(config('stigmacult.profile_types'));
@endphp
<!DOCTYPE html>
<html lang="{{ config("stigmacult.locales.$locale.hreflang", 'pt-BR') }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $seo->fullTitle() }}</title>
    @if ($seo->description)
        <meta name="description" content="{{ $seo->description }}">
    @endif
    <meta name="robots" content="{{ $seo->index ? 'index, follow' : 'noindex, nofollow' }}">
    @if ($seo->index)
        <link rel="canonical" href="{{ $seo->canonical }}">
        @foreach ($seo->alternates as $hreflang => $href)
            <link rel="alternate" hreflang="{{ $hreflang }}" href="{{ $href }}">
        @endforeach
        @if ($seo->alternates)
            <link rel="alternate" hreflang="x-default" href="{{ reset($seo->alternates) }}">
        @endif
    @endif
    <meta property="og:site_name" content="STIGMACULT">
    <meta property="og:title" content="{{ $seo->title }}">
    @if ($seo->description)<meta property="og:description" content="{{ $seo->description }}">@endif
    <meta property="og:url" content="{{ $seo->canonical }}">
    <meta property="og:image" content="{{ $seo->image ?? asset('images/brand/og-default.png') }}">
    <meta name="theme-color" content="#050505">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" href="{{ asset('icons/favicon-96.png') }}" type="image/png" sizes="96x96">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    @if ($seo->jsonLd)
        <script type="application/ld+json">{!! json_encode($seo->jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endif
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="flex min-h-full flex-col">
    @unless ($bare)
    <header x-data="{ open: false }" class="sticky top-0 z-40 border-b border-line/80 bg-ink/90 backdrop-blur">
        <div class="container-page flex h-16 items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="shrink-0" aria-label="STIGMACULT">
                <x-logo class="h-[22px] sm:h-7" />
            </a>

            <nav class="hidden items-center gap-6 text-sm md:flex">
                @auth
                    <a href="{{ route('dashboard') }}" class="hover:text-white">{{ __('My panel') }}</a>
                    @if (auth()->user()->is_admin)
                        <a href="{{ url('/admin') }}" class="hover:text-white">Admin</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button class="hover:text-white">{{ __('Log out') }}</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="hover:text-white">{{ __('Log in') }}</a>
                    <a href="{{ route('professionals') }}" class="btn-primary !py-2">{{ __('I am a professional') }}</a>
                @endauth
                @if (count($enabled) > 1)
                    <x-locale-switcher :enabled="$enabled" />
                @endif
            </nav>

            <button type="button" class="md:hidden -mr-2 p-2 text-white" @click="open = !open" :aria-expanded="open" aria-label="Menu">
                <svg x-show="!open" class="size-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                <svg x-show="open" x-cloak class="size-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>

        <div x-show="open" x-cloak x-transition.opacity class="border-t border-line md:hidden">
            <div class="container-page flex flex-col gap-1 py-4 text-base">
                @auth
                    <a href="{{ route('dashboard') }}" class="py-2 hover:text-white">{{ __('My panel') }}</a>
                    @if (auth()->user()->is_admin)
                        <a href="{{ url('/admin') }}" class="py-2 hover:text-white">Admin</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button class="py-2 hover:text-white">{{ __('Log out') }}</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="py-2 hover:text-white">{{ __('Log in') }}</a>
                    <a href="{{ route('professionals') }}" class="btn-primary mt-2">{{ __('I am a professional') }}</a>
                @endauth
                @if (count($enabled) > 1)
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($enabled as $code)
                            <a href="{{ route('locale.switch', ['code' => config("stigmacult.locales.$code.url"), 'to' => request()->getRequestUri()]) }}"
                               @class(['chip', 'chip-on' => $code === $locale])>{{ config("stigmacult.locales.$code.name") }}</a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </header>
    @endunless

    <main class="flex-1">
        {{ $slot }}
    </main>

    @unless ($bare)
    <footer class="mt-24 border-t border-line bg-abyss/40">
        <div class="container-page grid gap-10 py-12 text-sm sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr]">
            <div>
                <x-logo tagline class="h-9" />
                <p class="mt-4 max-w-xs text-iron">{{ __('Tattoo artists, body piercers and studios in Brazil and Portugal, organised by style, technique and city.') }}</p>
                <a href="{{ config('stigmacult.instagram_url') }}" target="_blank" rel="noopener noreferrer"
                   class="mt-5 inline-flex items-center gap-2.5 text-steel transition hover:text-teal" aria-label="{{ __('STIGMACULT on Instagram') }}">
                    <span class="grid size-10 place-items-center rounded-full border border-line transition hover:border-teal">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg>
                    </span>
                    <span class="text-sm">@@stigmacult.official</span>
                </a>
            </div>
            <div>
                <p class="display text-xs text-iron">{{ __('Explore') }}</p>
                <ul class="mt-4 space-y-2">
                    @foreach ($directoryTypes as $type)
                        <li><a href="{{ \App\Support\DirectoryUrl::make($type) }}" class="hover:text-white">{{ __('profile_type_plural.'.$type) }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <p class="display text-xs text-iron">{{ __('For professionals') }}</p>
                <ul class="mt-4 space-y-2">
                    <li><a href="{{ route('professionals') }}" class="hover:text-white">{{ __('I am a professional') }}</a></li>
                    <li><a href="{{ route('onboarding') }}" class="hover:text-white">{{ __('Create your profile') }}</a></li>
                    @auth
                        <li><a href="{{ route('dashboard') }}" class="hover:text-white">{{ __('My panel') }}</a></li>
                    @else
                        <li><a href="{{ route('login') }}" class="hover:text-white">{{ __('Log in') }}</a></li>
                    @endauth
                </ul>
            </div>
        </div>
        <div class="border-t border-line">
            <div class="container-page flex flex-col gap-3 py-5 text-xs text-iron sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                    <p>© {{ date('Y') }} STIGMACULT</p>
                    <a href="{{ route('contact') }}" class="hover:text-white">{{ __('Contact') }}</a>
                    @foreach (\App\Models\LegalPage::published() as $legalPage)
                        <a href="{{ $legalPage->url() }}" class="hover:text-white">{{ $legalPage->label(attribute: 'title') }}</a>
                    @endforeach
                    <a href="https://www.livroreclamacoes.pt/Inicio/" target="_blank" rel="noopener" class="hover:text-white">{{ __('Complaints book') }}</a>
                </div>
                @if (count($enabled) > 1)
                    <div class="flex flex-wrap gap-3">
                        @foreach ($enabled as $code)
                            <a href="{{ route('locale.switch', ['code' => config("stigmacult.locales.$code.url"), 'to' => request()->getRequestUri()]) }}"
                               @class(['hover:text-white', 'text-teal' => $code === $locale])>{{ config("stigmacult.locales.$code.name") }}</a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </footer>
    @endunless

    @livewireScripts
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
        }
    </script>
</body>
</html>
