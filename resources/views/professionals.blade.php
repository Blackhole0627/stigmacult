@php
    $profileCards = [
        [
            'type' => 'tattoo_artist',
            'image' => 'images/pro-tattoo.webp',
            'title' => __('Tattoo artist'),
            'text' => __('Show your styles, techniques and tattoo portfolio.'),
            'items' => [
                __('Complete professional profile'),
                __('Up to :n portfolio photos', ['n' => $limits['max_portfolio_images']]),
                __('Up to :n available projects', ['n' => $limits['max_projects']]),
                __('Styles and substyles'),
                __('Techniques and specialties'),
            ],
            'cta' => __('Choose tattoo artist'),
        ],
        [
            'type' => 'body_piercer',
            'image' => 'images/pro-piercer.webp',
            'title' => __('Body piercer'),
            'text' => __('Show your specialties and body piercing work.'),
            'items' => [
                __('Complete professional profile'),
                __('Up to :n portfolio photos', ['n' => $limits['max_portfolio_images']]),
                __('Up to :n available projects', ['n' => $limits['max_projects']]),
                __('Piercing types and specialties, Tooth Gems included'),
            ],
            'cta' => __('Choose body piercer'),
        ],
        [
            'type' => 'studio',
            'image' => 'images/pro-studio.webp',
            'title' => __('Studio'),
            'text' => __('Show your space, portfolio and team of professionals.'),
            'items' => [
                __('Studio profile'),
                __('Up to :n photos of the space', ['n' => $limits['max_space_photos']]),
                __('Up to :n portfolio photos', ['n' => $limits['studio_max_portfolio_images']]),
                __('Team presentation'),
                __('Styles of the professionals'),
            ],
            'cta' => __('Choose studio'),
        ],
    ];
    $features = [
        ['fingerprint', __('Artistic identity')],
        ['pin', __('Search by location')],
        ['layers', __('Professional portfolio')],
        ['chat', __('Direct contact with clients')],
        ['shield', __('No commissions')],
    ];
    $faq = [
        [__('Do I pay a commission on the work I book?'), __('No. You pay only the subscription. Clients talk to you directly and the whole amount of the work is yours.')],
        [__('Does paying more put me higher in the results?'), __('No. There is no paid highlight. The order of the results comes from what the client searches: style, technique and city.')],
        [__('Can I work in more than one city?'), __('Yes. You choose a base city and you can add other cities where you also work.')],
        [__('Can I link my profile to a studio?'), __('Yes. You ask from your panel and the studio confirms. From then on you appear in the studio team and the studio appears on your profile.')],
        [__('What happens when the subscription ends?'), __('Your profile leaves the search and the page goes offline, but your portfolio and data stay saved. When you renew, everything comes back.')],
    ];
@endphp
<x-layout :seo="$seo">
    {{-- Hero --}}
    <section class="relative overflow-hidden border-b border-line">
        <div class="absolute inset-y-0 right-0 hidden w-[55%] lg:block" aria-hidden="true">
            <img src="{{ asset('images/pro-hero.webp') }}" alt="" class="size-full object-cover object-top">
            <div class="absolute inset-0 bg-gradient-to-r from-ink via-ink/40 to-transparent"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-ink/80 via-transparent to-transparent"></div>
        </div>
        <img src="{{ asset('images/pro-hero.webp') }}" alt="" class="absolute inset-0 size-full object-cover object-top opacity-25 lg:hidden" aria-hidden="true">
        <div class="absolute inset-0 bg-gradient-to-b from-ink/30 to-ink lg:hidden" aria-hidden="true"></div>

        <div class="container-page relative py-16 sm:py-24 lg:py-32">
            <div class="max-w-xl">
                <p class="flex items-center gap-4 text-xs tracking-[0.3em] text-steel uppercase">
                    {{ __('For professionals of body art culture') }}
                    <span class="h-px w-12 bg-teal"></span>
                </p>
                <h1 class="display mt-6 text-3xl leading-[1.1] font-semibold uppercase sm:text-5xl">
                    {{ __('Your art deserves to be found.') }}<br>
                    <span class="text-teal">{{ __('Not boosted.') }}</span>
                </h1>
                <p class="mt-6 text-base text-steel/90 sm:text-lg">
                    {{ __('On STIGMACULT, the relevance of the results is defined by what the client searches. Not by what the professional pays.') }}
                </p>
                <a href="#profiles" class="btn-primary mt-9 !px-7 !py-3.5">{{ __('Choose your professional profile') }} <span aria-hidden="true">›</span></a>
            </div>
        </div>
    </section>

    {{-- Features --}}
    <section class="border-b border-line bg-abyss/40">
        <div class="container-page grid grid-cols-2 gap-y-8 py-10 sm:grid-cols-3 lg:grid-cols-5 lg:divide-x lg:divide-line">
            @foreach ($features as [$icon, $label])
                <div class="flex flex-col items-center gap-3 px-2 text-center">
                    <svg class="size-9 text-teal" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                        @switch($icon)
                            @case('fingerprint')<path d="M12 11v4m-4-4a4 4 0 0 1 8 0v2m-12 0a8 8 0 0 1 16 0M7 20c.5-1.5 1-3.5 1-5m8 5c-.3-1-.6-2.3-.8-3.6M12 3a8 8 0 0 0-6 2.7"/>@break
                            @case('pin')<path d="M12 21s-7-6.1-7-11a7 7 0 1 1 14 0c0 4.9-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>@break
                            @case('layers')<path d="m12 3 9 5-9 5-9-5 9-5z"/><path d="m3 13 9 5 9-5"/><path d="m3 17.5 9 5 9-5" opacity=".6"/>@break
                            @case('chat')<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.4A8 8 0 1 1 21 12z"/><path d="M8.5 12h.01M12 12h.01M15.5 12h.01" stroke-width="2.4"/>@break
                            @case('shield')<path d="M12 3 4 6v6c0 4.4 3.4 8.3 8 9 4.6-.7 8-4.6 8-9V6l-8-3z"/><path d="m8.5 12 2.5 2.5 4.5-5"/>@break
                        @endswitch
                    </svg>
                    <span class="text-sm text-white">{{ $label }}</span>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Profile types --}}
    <section id="profiles" class="container-page scroll-mt-20 py-16 sm:py-20">
        <div class="flex items-center justify-center gap-5">
            <span class="hidden h-px w-16 bg-teal sm:block"></span>
            <h2 class="display text-center text-xl uppercase sm:text-2xl">{{ __('Choose your professional profile') }}</h2>
            <span class="hidden h-px w-16 bg-teal sm:block"></span>
        </div>
        <p class="mt-3 text-center text-steel">{{ __('One proposal for everyone: visibility based on what the client searches.') }}</p>

        <div class="mt-10 grid gap-5 md:grid-cols-3">
            @foreach ($profileCards as $card)
                <div class="card flex flex-col overflow-hidden transition hover:border-teal/60">
                    <div class="aspect-[2/1] overflow-hidden bg-abyss">
                        <img src="{{ asset($card['image']) }}" alt="" loading="lazy" class="size-full object-cover">
                    </div>
                    <div class="flex flex-1 flex-col p-6">
                        <h3 class="display text-lg uppercase">{{ $card['title'] }}</h3>
                        <p class="mt-2 text-sm text-steel">{{ $card['text'] }}</p>
                        <ul class="mt-5 mb-8 space-y-2.5 text-sm text-white">
                            @foreach ($card['items'] as $item)
                                <li class="flex gap-3">
                                    <svg class="mt-0.5 size-4 shrink-0 text-teal" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg>
                                    {{ $item }}
                                </li>
                            @endforeach
                        </ul>
                        <a href="{{ route('onboarding', ['tipo' => $card['type']]) }}" class="btn-primary mt-auto w-full justify-between">{{ $card['cta'] }} <span aria-hidden="true">›</span></a>
                    </div>
                </div>
            @endforeach
        </div>
        <p class="mt-6 text-center text-sm text-steel">
            {{ __('Do you tattoo and pierce?') }}
            <a href="{{ route('onboarding', ['tipo' => \App\Models\Profile::COMBINED]) }}" class="link">{{ __('Create one profile with both') }}</a>
        </p>
    </section>

    {{-- Subscription and fair search, in one place --}}
    <section class="container-page">
        <div class="grid gap-8 rounded-2xl border border-teal/60 bg-abyss/60 p-6 shadow-[0_0_60px_-30px_#00b2a9] sm:p-8 md:grid-cols-2 md:divide-x md:divide-line">
            <div class="flex gap-5">
                <svg class="size-12 shrink-0 text-teal" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4M9 15.5h2m-1-1v2m4-1h2m-1-1v2"/></svg>
                <div>
                    <h2 class="display text-lg uppercase">{{ __('Annual subscription') }}</h2>
                    <p class="mt-2 text-steel">{{ __('One payment for a full year on STIGMACULT.') }}</p>
                    @if ($plan)
                        <p class="mt-4">
                            <span class="display text-2xl text-teal">{{ $plan->priceLabel() }}</span>
                            <span class="text-sm text-iron">/ {{ trans_choice('{1} month|[2,*] :count months', $plan->months, ['count' => $plan->months]) }}</span>
                        </p>
                        @if ($plan->monthlyLabel())
                            <p class="text-sm text-iron">{{ __('Equivalent to :price per month', ['price' => $plan->monthlyLabel()]) }}</p>
                        @endif
                    @endif
                </div>
            </div>
            <div class="flex gap-5 md:pl-8">
                <svg class="size-12 shrink-0 text-teal" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3"/><circle cx="5" cy="10" r="2.2"/><circle cx="19" cy="10" r="2.2"/><path d="M6.5 20a5.5 5.5 0 0 1 11 0M1.5 19a3.5 3.5 0 0 1 5-3.2M22.5 19a3.5 3.5 0 0 0-5-3.2"/></svg>
                <div>
                    <h2 class="display text-lg uppercase">{{ __('Equal conditions in the search') }}</h2>
                    <p class="mt-2 text-steel">{{ __('No professional can pay for priority. No commissions on your work.') }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- How clients find you --}}
    <section class="container-page py-16 sm:py-20">
        <div class="flex items-center justify-center gap-5">
            <span class="hidden h-px w-16 bg-teal sm:block"></span>
            <h2 class="display text-center text-xl uppercase sm:text-2xl">{{ __('How your client finds you') }}</h2>
            <span class="hidden h-px w-16 bg-teal sm:block"></span>
        </div>
        <ol class="mt-10 grid gap-8 sm:grid-cols-3">
            @foreach ([__('Searches by style or specialty.'), __('Chooses the location (city and country).'), __('Finds your profile, sees your work and gets in touch.')] as $i => $step)
                <li class="flex items-start gap-4">
                    <span class="display flex size-10 shrink-0 items-center justify-center rounded-lg border-2 border-teal text-teal">{{ $i + 1 }}</span>
                    <span class="pt-2 text-white">{{ $step }}</span>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- Questions --}}
    <section class="container-page max-w-3xl">
        <h2 class="display text-center text-lg uppercase">{{ __('Frequent questions') }}</h2>
        <div class="mt-8 divide-y divide-line rounded-2xl border border-line">
            @foreach ($faq as [$question, $answer])
                <details class="group px-5 py-4 sm:px-6">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-white">
                        {{ $question }}
                        <span class="text-teal transition group-open:rotate-45" aria-hidden="true">+</span>
                    </summary>
                    <p class="mt-3 text-steel">{{ $answer }}</p>
                </details>
            @endforeach
        </div>
    </section>

    {{-- Final call --}}
    <section class="container-page mt-20">
        <div class="card relative overflow-hidden">
            <x-symbol class="pointer-events-none absolute -bottom-16 -left-10 h-72 w-auto text-teal/[0.06]" />
            <div class="relative flex flex-col items-start gap-8 p-6 sm:p-10 md:flex-row md:items-center md:justify-between">
                <div>
                    <p class="flex items-center gap-4 text-xs tracking-[0.3em] text-steel uppercase">{{ __('Join STIGMACULT') }} <span class="h-px w-10 bg-teal"></span></p>
                    <h2 class="display mt-4 text-2xl leading-tight uppercase sm:text-3xl">
                        {{ __('Give more visibility') }}<br><span class="text-teal">{{ __('to your artistic identity.') }}</span>
                    </h2>
                </div>
                <a href="#profiles" class="btn-primary shrink-0 !px-7 !py-3.5">{{ __('Choose your profile now') }} <span aria-hidden="true">›</span></a>
            </div>
        </div>
    </section>
</x-layout>
