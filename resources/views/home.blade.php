@php
    use App\Support\DirectoryUrl;
    $plurals = collect(config('stigmacult.profile_types'))->map(fn ($info) => $info['plural'][app()->getLocale()]);
    $countryPaths = $countries->mapWithKeys(fn ($country) => [$country->country_code => $country->slug]);
    $defaultCountry = array_search(app()->getLocale(), config('stigmacult.country_locale'), true) ?: $countries->first()?->country_code;
    $sectionTitles = [
        'tattoo_artist' => [__('Explore by style'), __('All tattoo artists')],
        'body_piercer' => [__('Explore by body area'), __('All body piercers')],
        'studio' => [__('Explore studios by service'), __('All studios')],
    ];
@endphp
<x-layout :seo="$seo">
<div x-data="{ type: 'tattoo_artist' }">
    {{-- Hero with the search --}}
    <section class="relative overflow-hidden border-b border-line">
        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(55%_70%_at_85%_10%,#10343a_0%,transparent_70%)]"></div>
        <x-symbol class="pointer-events-none absolute -top-10 -right-24 hidden h-[560px] w-auto text-teal/[0.04] lg:block" />

        <div class="container-page relative grid items-center gap-12 py-14 sm:py-20 lg:grid-cols-[1.1fr_1fr] lg:py-24">
            <div>
                <p class="text-xs tracking-[0.35em] text-teal uppercase">Mod · Body Art · Culture</p>
                <h1 class="display mt-5 text-3xl leading-[1.1] font-semibold sm:text-5xl">
                    {{ __('Find your artist.') }}<br><span class="text-teal">{{ __('By style, by city.') }}</span>
                </h1>
                <p class="mt-6 max-w-xl text-base text-steel/90 sm:text-lg">
                    {{ __('Tattoo artists, body piercers and studios in Brazil and Portugal, organised by style, technique and city.') }}
                </p>

                <form
                    x-data="{
                        q: '', place: null, country: @js($defaultCountry), countryPaths: @js($countryPaths), results: [], open: false, active: 0, timer: null,
                        plurals: @js($plurals),
                        search() {
                            this.place = null;
                            clearTimeout(this.timer);
                            if (this.q.trim().length < 2) { this.results = []; this.open = false; return; }
                            this.timer = setTimeout(async () => {
                                const res = await fetch('{{ route('places.search') }}?q=' + encodeURIComponent(this.q) + (this.country ? '&country=' + this.country : ''), { headers: { Accept: 'application/json' } });
                                this.results = await res.json(); this.open = true; this.active = 0;
                            }, 180);
                        },
                        pick(r) { if (!r) return; this.place = r; this.q = r.label; this.open = false; },
                        go() {
                            if (!this.place && this.results.length && this.q.trim().length >= 2) { this.place = this.results[0]; }
                            window.location = '{{ url(config('stigmacult.locales.'.app()->getLocale().'.url')) }}/' + this.plurals[this.type] + (this.place ? '/' + this.place.path : (this.country ? '/' + this.countryPaths[this.country] : ''));
                        },
                    }"
                    @submit.prevent="go()"
                    @click.outside="open = false"
                    class="card mt-9 max-w-xl p-2 shadow-[0_0_60px_-20px_#00b2a955]"
                    role="search"
                >
                    <div class="flex gap-1 p-1" role="radiogroup" aria-label="{{ __('I am looking for') }}">
                        @foreach ($plurals as $type => $plural)
                            <button type="button" role="radio" @click="type = '{{ $type }}'" :aria-checked="type === '{{ $type }}'"
                                    :class="type === '{{ $type }}' ? 'bg-teal text-ink' : 'text-steel hover:text-white'"
                                    class="flex-1 rounded-lg px-2 py-2 text-xs font-semibold transition sm:text-sm">
                                {{ __('profile_type_plural.'.$type) }}
                            </button>
                        @endforeach
                    </div>
                    @if ($countries->count() > 1)
                        <div class="flex flex-wrap items-center gap-2 px-2 pt-2 pb-1" role="radiogroup" aria-label="{{ __('Country') }}">
                            @foreach ($countries as $country)
                                <button type="button" role="radio" @click="country = @js($country->country_code); place = null; results = []; q = ''"
                                        :aria-checked="country === @js($country->country_code)"
                                        :class="country === @js($country->country_code) ? 'border-teal bg-teal-soft text-white' : 'border-line text-steel hover:border-iron'"
                                        class="inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-semibold transition sm:text-sm">
                                    <x-flag :code="$country->country_code" />
                                    {{ $country->label() }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                    <div class="relative mt-1 flex flex-col gap-2 sm:flex-row">
                        <div class="relative flex-1">
                            <svg class="pointer-events-none absolute top-1/2 left-3.5 size-5 -translate-y-1/2 text-teal" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M12 21s-7-6.1-7-11a7 7 0 1 1 14 0c0 4.9-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
                            <input type="text" x-model="q" @input="search()" @focus="open = results.length > 0"
                                   @keydown.arrow-down.prevent="active = Math.min(active + 1, results.length - 1)"
                                   @keydown.arrow-up.prevent="active = Math.max(active - 1, 0)"
                                   @keydown.enter="if (open && results[active]) { $event.preventDefault(); pick(results[active]); }"
                                   @keydown.escape="open = false"
                                   class="input !border-transparent !bg-abyss pl-11" autocomplete="off" role="combobox" :aria-expanded="open"
                                   placeholder="{{ __('City, state or district') }}" aria-label="{{ __('Where') }}">
                            <ul x-show="open && results.length" x-cloak class="absolute z-30 mt-1 max-h-72 w-full overflow-auto rounded-lg border border-line bg-panel py-1 shadow-2xl" role="listbox">
                                <template x-for="(r, i) in results" :key="r.id">
                                    <li>
                                        <button type="button" @click="pick(r)" @mouseenter="active = i" :class="i === active ? 'bg-abyss text-white' : ''"
                                                class="flex w-full items-center justify-between gap-3 px-3.5 py-2.5 text-left text-sm">
                                            <span x-text="r.label"></span><span x-text="r.hint" class="shrink-0 text-xs text-iron"></span>
                                        </button>
                                    </li>
                                </template>
                            </ul>
                        </div>
                        <button type="submit" class="btn-primary sm:!px-7">
                            <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                            {{ __('Search') }}
                        </button>
                    </div>
                </form>

                <p class="mt-5 text-sm text-iron">
                    {{ __('Are you a tattoo artist, body piercer or studio?') }}
                    <a href="{{ route('professionals') }}" class="link">{{ __('See how to join') }}</a>
                </p>
            </div>

            {{-- Brand artwork, edges faded into the page background --}}
            <div class="relative mx-auto w-full max-w-md lg:-my-10 lg:max-w-none" aria-hidden="true">
                <img src="{{ asset('images/home-hero.webp') }}?v={{ filemtime(public_path('images/home-hero.webp')) }}"
                     srcset="{{ asset('images/home-hero-640.webp') }}?v={{ filemtime(public_path('images/home-hero-640.webp')) }} 640w, {{ asset('images/home-hero.webp') }}?v={{ filemtime(public_path('images/home-hero.webp')) }} 1100w"
                     sizes="(min-width: 1024px) 45vw, 28rem"
                     width="1100" height="1284" alt="" fetchpriority="high"
                     class="h-auto w-full [mask-image:radial-gradient(closest-side,#000_62%,transparent_100%)]">
            </div>
        </div>
    </section>

    {{-- Category cards: style families, piercing areas or studio services, following the hero tab --}}
    @foreach ($categories as $catType => $families)
        @continue($families->isEmpty())
        <section class="container-page mt-16" x-show="type === @js($catType)" @if (! $loop->first) x-cloak @endif>
            <div class="flex items-end justify-between gap-4">
                <h2 class="display text-lg">{{ $sectionTitles[$catType][0] }}</h2>
                <a href="{{ DirectoryUrl::make($catType) }}" class="link shrink-0 text-sm">{{ $sectionTitles[$catType][1] }} →</a>
            </div>
            <div class="mt-6 grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3">
                @foreach ($families as $family)
                    @php($image = $family['term']->cardImageUrl())
                    <a href="{{ DirectoryUrl::make($catType, null, [$family['term']]) }}"
                       class="group relative block aspect-[3/2] overflow-hidden rounded-2xl border border-line bg-abyss transition duration-300 hover:border-teal hover:shadow-[0_0_30px_-8px_#00b2a9aa] sm:aspect-[2/1]">
                        @if ($image)
                            <img src="{{ $image }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover transition duration-700 group-hover:scale-105">
                        @else
                            <div class="absolute inset-0 bg-[radial-gradient(80%_100%_at_100%_0%,#10343a_0%,transparent_70%)]"></div>
                            <x-symbol class="absolute -top-4 -right-4 h-28 w-auto text-teal/10 transition group-hover:text-teal/25" />
                        @endif
                        <div class="absolute inset-0 bg-gradient-to-t from-ink/90 via-ink/30 to-transparent sm:bg-gradient-to-r sm:from-ink/85 sm:via-ink/40"></div>
                        <div class="absolute inset-x-0 bottom-0 p-3 sm:p-5">
                            <span class="display block text-[11px] leading-tight text-white [overflow-wrap:anywhere] min-[400px]:text-xs sm:text-xl">{{ $family['term']->label() }}</span>
                            <span class="mt-2 block h-0.5 w-10 bg-teal transition-all duration-300 group-hover:w-20 sm:mt-3 sm:w-14"></span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endforeach

    {{-- Newest public profiles --}}
    @if ($latest->isNotEmpty())
        <section class="container-page mt-20">
            <h2 class="display text-lg">{{ __('New on Stigmacult') }}</h2>
            <div class="mt-6 grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-4">
                @foreach ($latest as $profile)
                    <x-profile-card :profile="$profile" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- The three kinds of profile --}}
    <section class="container-page mt-20 grid gap-4 sm:grid-cols-3">
        @foreach ([
            ['tattoo_artist', __('Styles, techniques and specialties of each artist.')],
            ['body_piercer', __('Piercings by body area, specialties and jewellery.')],
            ['studio', __('Studios with their resident artists and space.')],
        ] as [$type, $text])
            <a href="{{ DirectoryUrl::make($type) }}" class="group card block p-6 transition hover:border-teal/60">
                <div class="flex items-center justify-between">
                    <h2 class="display text-sm text-white">{{ __('profile_type_plural.'.$type) }}</h2>
                    <span class="text-teal transition group-hover:translate-x-1">→</span>
                </div>
                <p class="mt-3 text-sm text-steel/80">{{ $text }}</p>
            </a>
        @endforeach
    </section>

    {{-- Places with public profiles: internal links for visitors and for Google --}}
    @if ($popular->isNotEmpty())
        <section class="container-page mt-20">
            <h2 class="display text-sm text-iron">{{ __('Popular places') }}</h2>
            <div class="mt-4 flex flex-wrap gap-2">
                @foreach ($popular as $city)
                    <a href="{{ DirectoryUrl::make('tattoo_artist', $city) }}" class="chip hover:border-teal hover:text-white">{{ $city->label() }}</a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- For professionals --}}
    <section class="container-page mt-20">
        <div class="card relative overflow-hidden">
            <x-symbol class="pointer-events-none absolute -right-10 -bottom-16 h-72 w-auto text-teal/[0.05]" />
            <div class="relative grid gap-10 p-6 sm:p-10 md:grid-cols-2">
                <div>
                    <h2 class="display text-lg">{{ __('Your work, found by the right people') }}</h2>
                    <p class="mt-4 text-steel/90">{{ __('Create your profile in four short steps. You can complete the details later.') }}</p>
                    <a href="{{ route('professionals') }}" class="btn-primary mt-8">{{ __('I am a professional') }}</a>
                </div>
                <ol class="space-y-4">
                    @foreach ([__('Account and profile type'), __('Base city and service cities'), __('Main styles'), __('Photo, short bio and contact')] as $i => $step)
                        <li class="flex items-center gap-4">
                            <span class="display flex size-9 shrink-0 items-center justify-center rounded-full border border-teal/60 text-xs text-teal">{{ $i + 1 }}</span>
                            <span class="text-white">{{ $step }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>
</div>
</x-layout>
