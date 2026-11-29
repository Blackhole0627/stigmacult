@php
    // Every public photo, in page order, for the full-screen viewer.
    $gallery = $portfolio->concat($projects)->concat($space)->flatMap(fn ($work) => $work->images->map(fn ($image) => [
        'src' => $image->url(),
        'title' => $work->title,
        'text' => $work->description,
        'price' => $work->priceLabel(),
        'status' => $work->kind === 'project' ? __('work_status.'.$work->status) : null,
    ]))->values();
    $galleryIndex = 0;
    $coverFallback = $portfolio->first()?->images->first()?->url();
    $isStudio = $profile->isStudio();
    $galleries = collect(['portfolio' => $portfolio, 'project' => $projects, 'space' => $space])->filter(fn ($items) => $items->isNotEmpty());
    $galleryLabels = ['portfolio' => __('Work done'), 'project' => __('Available projects'), 'space' => __('The space')];
@endphp
<x-layout :seo="$seo">
    @unless ($visible)
        <div class="border-b border-amber-500/30 bg-amber-500/10">
            <div class="container-page py-3 text-sm text-amber-200">
                {{ __('Preview. This profile is not public yet.') }}
                @if ($profile->status !== 'published') {{ __('It has not been published.') }}
                @elseif (! $profile->hasActiveSubscription()) {{ __('It becomes public when the subscription is active.') }}
                @else {{ __('The market of this city is not open yet.') }}
                @endif
            </div>
        </div>
    @endunless

    <div x-data="{
            items: @js($gallery), open: false, i: 0,
            show(n) { this.i = n; this.open = true; document.body.classList.add('overflow-hidden'); },
            close() { this.open = false; document.body.classList.remove('overflow-hidden'); },
            next() { this.i = (this.i + 1) % this.items.length; },
            prev() { this.i = (this.i - 1 + this.items.length) % this.items.length; },
         }"
         @keydown.escape.window="close()" @keydown.arrow-right.window="open && next()" @keydown.arrow-left.window="open && prev()">

        {{-- Cover --}}
        <div class="relative h-44 overflow-hidden border-b border-line bg-abyss sm:h-72">
            @if ($profile->coverUrl())
                <img src="{{ $profile->coverUrl() }}" alt="" class="size-full object-cover opacity-80">
            @elseif ($coverFallback)
                <img src="{{ $coverFallback }}" alt="" class="size-full scale-110 object-cover opacity-40 blur-2xl">
            @else
                <div class="size-full bg-[radial-gradient(70%_120%_at_20%_0%,#10343a_0%,transparent_70%)]"></div>
                <x-symbol class="absolute top-6 right-6 h-40 w-auto text-teal/[0.06] sm:h-56" />
            @endif
            <div class="absolute inset-0 bg-gradient-to-t from-ink via-transparent to-transparent"></div>
        </div>

        <div class="container-page">
            {{-- Header --}}
            <div class="relative z-10 -mt-16 flex flex-col gap-5 sm:-mt-20 sm:flex-row sm:items-end">
                <div class="size-28 shrink-0 overflow-hidden rounded-2xl border-4 border-ink bg-panel shadow-2xl sm:size-36">
                    @if ($profile->avatarUrl())
                        <img src="{{ $profile->avatarUrl() }}" alt="{{ $profile->name }}" class="size-full object-cover">
                    @else
                        <x-placeholder :name="$profile->name" />
                    @endif
                </div>
                <div class="min-w-0 flex-1 pb-1">
                    <p class="text-xs tracking-[0.25em] text-teal uppercase">{{ $profile->typeLabel() }}</p>
                    <h1 class="mt-1 text-2xl font-bold sm:text-4xl">{{ $profile->name }}</h1>
                    <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-steel">
                        @if ($profile->baseLocation)
                            <span class="flex items-center gap-1.5">
                                <svg class="size-4 text-teal" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M12 21s-7-6.1-7-11a7 7 0 1 1 14 0c0 4.9-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
                                {{ $profile->baseLocation->fullLabel() }}
                            </span>
                        @endif
                        @if ($portfolio->isNotEmpty())
                            <span class="text-iron">{{ trans_choice('{1} 1 piece|[2,*] :count pieces', $portfolio->count(), ['count' => $portfolio->count()]) }}</span>
                        @endif
                        @if ($projects->isNotEmpty())
                            <span class="text-iron">{{ trans_choice('{1} 1 available project|[2,*] :count available projects', $projects->count(), ['count' => $projects->count()]) }}</span>
                        @endif
                    </div>
                </div>
                @auth
                    @if (auth()->id() === $profile->user_id)
                        <a href="{{ route('profiles.edit', $profile) }}" class="btn-ghost !py-2 sm:mb-1">{{ __('Edit profile') }}</a>
                    @endif
                @endauth
            </div>

            <div class="mt-8 grid gap-10 lg:grid-cols-[1fr_320px]">
                <div class="min-w-0 space-y-12">
                    {{-- About and professional details: always visible, whatever gallery is open --}}
                    @if ($profile->headline || $profile->bio || $groups)
                        <section id="about" class="space-y-8">
                            @if ($profile->headline || $profile->bio)
                                <div>
                                    <h2 class="display text-sm">{{ __('About') }}</h2>
                                    @if ($profile->headline)
                                        <p class="mt-4 text-lg text-white">{{ $profile->headline }}</p>
                                    @endif
                                    @if ($profile->bio && $profile->bio !== $profile->headline)
                                        <div class="mt-3 leading-relaxed whitespace-pre-line text-steel/90">{{ $profile->bio }}</div>
                                    @endif
                                </div>
                            @endif

                            @if ($groups)
                                <div class="grid gap-6 sm:grid-cols-2">
                                    @foreach ($groups as $group)
                                        <div @class(['sm:col-span-2' => $loop->first])>
                                            <h3 class="display text-xs text-iron">{{ $group['dimension'] }}</h3>
                                            <div class="mt-3 flex flex-wrap gap-2">
                                                @foreach ($group['terms'] as $term)
                                                    <span @class(['chip', 'border-teal/40 text-white' => $loop->parent->first])>{{ $term }}</span>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </section>
                    @endif

                    {{-- Studio team, from each professional's own profile --}}
                    @if ($isStudio && $links->isNotEmpty())
                        <section id="team">
                            <h2 class="display text-sm">{{ __('Professionals at the studio') }}</h2>
                            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                                @foreach ($links as $link)
                                    <x-team-card :profile="$link" />
                                @endforeach
                            </div>
                        </section>
                    @endif

                    {{-- Galleries as tabs: work done / available projects, or work done / the space for studios --}}
                    @if ($galleries->isNotEmpty())
                        <section id="galleries" class="scroll-mt-24" x-data="{ tab: @js($galleries->keys()->first()) }">
                            <div class="flex gap-6 overflow-x-auto border-b border-line text-sm [scrollbar-width:none]" role="tablist">
                                @foreach ($galleries as $kind => $items)
                                    <button type="button" role="tab" @click="tab = @js($kind)" :aria-selected="tab === @js($kind)"
                                            :class="tab === @js($kind) ? 'border-teal font-semibold text-white' : 'border-transparent text-iron hover:text-white'"
                                            class="shrink-0 border-b-2 pb-3 transition">
                                        {{ $galleryLabels[$kind] }} <span class="ml-1 text-xs font-normal text-iron">{{ $items->count() }}</span>
                                    </button>
                                @endforeach
                            </div>

                            {{-- Panels stay in this order: the photo viewer counts photos in the same order --}}
                            @if ($portfolio->isNotEmpty())
                                <div x-show="tab === 'portfolio'" role="tabpanel" class="mt-5 grid grid-cols-2 gap-2 sm:grid-cols-3 sm:gap-3">
                                    @foreach ($portfolio as $work)
                                        <button type="button" @click="show({{ $galleryIndex }})" class="group relative aspect-square overflow-hidden rounded-xl bg-abyss text-left">
                                            <img src="{{ $work->images->first()->thumbUrl() }}" alt="{{ $work->title }}" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-105">
                                            <span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-ink/90 to-transparent px-3 pt-10 pb-2.5 text-xs font-medium text-white opacity-0 transition group-hover:opacity-100">{{ $work->title }}</span>
                                            @if ($work->images->count() > 1)
                                                <span class="absolute top-2 right-2 rounded-md bg-ink/70 px-1.5 py-0.5 text-[11px] text-white">1/{{ $work->images->count() }}</span>
                                            @endif
                                        </button>
                                        @php($galleryIndex += $work->images->count())
                                    @endforeach
                                </div>
                            @endif

                            @if ($projects->isNotEmpty())
                                <div x-show="tab === 'project'" @if ($galleries->keys()->first() !== 'project') x-cloak @endif role="tabpanel" class="mt-5">
                                    <p class="text-sm text-iron">{{ __('Designs ready to be tattooed. Talk to the artist to book.') }}</p>
                                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                                        @foreach ($projects as $work)
                                            <button type="button" @click="show({{ $galleryIndex }})" class="group card flex overflow-hidden text-left transition hover:border-teal/60">
                                                <div class="relative w-2/5 shrink-0 bg-abyss">
                                                    <img src="{{ $work->images->first()->thumbUrl() }}" alt="{{ $work->title }}" loading="lazy" class="absolute inset-0 size-full object-cover">
                                                </div>
                                                <div class="flex min-h-36 flex-1 flex-col p-4">
                                                    <span @class(['self-start rounded-full border px-2 py-0.5 text-[11px]', 'border-teal/50 bg-teal-soft text-teal' => $work->status === 'available', 'border-amber-400/40 bg-amber-400/10 text-amber-300' => $work->status === 'reserved'])>{{ __('work_status.'.$work->status) }}</span>
                                                    <p class="mt-2 font-semibold text-white">{{ $work->title }}</p>
                                                    @if ($work->description)
                                                        <p class="mt-1 line-clamp-2 text-sm text-iron">{{ $work->description }}</p>
                                                    @endif
                                                    @if ($work->priceLabel())
                                                        <p class="mt-auto pt-3 font-display text-sm text-teal">{{ $work->priceLabel() }}</p>
                                                    @endif
                                                </div>
                                            </button>
                                            @php($galleryIndex += $work->images->count())
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if ($space->isNotEmpty())
                                <div x-show="tab === 'space'" @if ($galleries->keys()->first() !== 'space') x-cloak @endif role="tabpanel" class="mt-5 grid grid-cols-2 gap-2 sm:grid-cols-3 sm:gap-3">
                                    @foreach ($space as $work)
                                        @foreach ($work->images as $image)
                                            <button type="button" @click="show({{ $galleryIndex + $loop->index }})" class="group relative aspect-[4/3] overflow-hidden rounded-xl bg-abyss text-left">
                                                <img src="{{ $image->thumbUrl() }}" alt="{{ $work->title }}" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-105">
                                                <span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-ink/90 to-transparent px-3 pt-8 pb-2 text-xs font-medium text-white">{{ $work->title }}</span>
                                            </button>
                                        @endforeach
                                        @php($galleryIndex += $work->images->count())
                                    @endforeach
                                </div>
                            @endif
                        </section>
                    @endif
                </div>

                <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
                    <div class="card p-5">
                        <h2 class="display text-xs text-iron">{{ __('Contact') }}</h2>
                        <div class="mt-4 flex flex-col gap-2">
                            @if ($profile->whatsapp)
                                <a href="https://wa.me/{{ preg_replace('/\D/', '', $profile->whatsapp) }}" target="_blank" rel="noopener nofollow" class="btn-primary">WhatsApp</a>
                            @endif
                            @if ($profile->instagram)
                                <a href="https://instagram.com/{{ ltrim($profile->instagram, '@') }}" target="_blank" rel="noopener nofollow" @class(['btn-primary' => ! $profile->whatsapp, 'btn-ghost' => $profile->whatsapp])>Instagram · {{ '@'.ltrim($profile->instagram, '@') }}</a>
                            @endif
                            @if ($profile->phone)
                                <a href="tel:{{ preg_replace('/[^\d+]/', '', $profile->phone) }}" class="btn-ghost">{{ $profile->phone }}</a>
                            @endif
                            @if ($profile->public_email)
                                <a href="mailto:{{ $profile->public_email }}" class="btn-ghost">{{ __('Email') }}</a>
                            @endif
                            @if ($profile->website)
                                <a href="{{ $profile->website }}" target="_blank" rel="noopener nofollow" class="btn-ghost">{{ __('Website') }}</a>
                            @endif
                        </div>
                    </div>

                    <div class="card p-5 text-sm">
                        <h2 class="display text-xs text-iron">{{ __('Where') }}</h2>
                        @if ($addressLines = $profile->publicAddressLines())
                            <address class="mt-3 text-white not-italic">
                                @foreach ($addressLines as $line)
                                    <span class="block">{{ $line }}</span>
                                @endforeach
                                @if ($profile->baseLocation)
                                    <span class="block text-steel">{{ $profile->baseLocation->fullLabel() }}</span>
                                @endif
                            </address>
                        @endif
                        @if ($profile->baseLocation)
                            <p class="mt-3"><span class="text-iron">{{ __('Base city') }}:</span>
                                <a href="{{ \App\Support\DirectoryUrl::make($profile->type, $profile->baseLocation) }}" class="text-white hover:text-teal">{{ $profile->baseLocation->fullLabel() }}</a>
                            </p>
                        @endif
                        @if ($profile->serviceAreas->isNotEmpty())
                            <p class="mt-2 text-iron">{{ __('Also works in') }}:</p>
                            <ul class="mt-1 space-y-1 text-white">
                                @foreach ($profile->serviceAreas as $area)
                                    <li>{{ $area->fullLabel() }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    @if (! $isStudio && $links->isNotEmpty())
                        <div class="card p-5">
                            <h2 class="display text-xs text-iron">{{ __('Works at') }}</h2>
                            <div class="mt-4 space-y-3">
                                @foreach ($links as $link)
                                    <x-profile-mini :profile="$link" />
                                @endforeach
                            </div>
                        </div>
                    @endif
                </aside>
            </div>
        </div>

        {{-- Full-screen viewer --}}
        <template x-if="items.length">
            <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex flex-col bg-ink/95 backdrop-blur" @click.self="close()" role="dialog" aria-modal="true">
                <div class="flex items-center justify-between p-4 text-sm text-iron">
                    <span x-text="(i + 1) + ' / ' + items.length"></span>
                    <button type="button" @click="close()" class="p-2 text-white" aria-label="{{ __('Close') }}">
                        <svg class="size-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                </div>
                <div class="relative flex min-h-0 flex-1 items-center justify-center px-4" @click.self="close()"
                     x-data="{ x: 0 }" @touchstart="x = $event.touches[0].clientX" @touchend="const d = $event.changedTouches[0].clientX - x; if (Math.abs(d) > 50) { d < 0 ? next() : prev() }">
                    <img :src="items[i].src" :alt="items[i].title" class="max-h-full max-w-full rounded-lg object-contain shadow-2xl">
                    <button type="button" x-show="items.length > 1" @click="prev()" class="absolute left-2 rounded-full bg-panel/80 p-3 text-white hover:bg-panel sm:left-6" aria-label="{{ __('Previous') }}">
                        <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 6l-6 6 6 6"/></svg>
                    </button>
                    <button type="button" x-show="items.length > 1" @click="next()" class="absolute right-2 rounded-full bg-panel/80 p-3 text-white hover:bg-panel sm:right-6" aria-label="{{ __('Next') }}">
                        <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 6l6 6-6 6"/></svg>
                    </button>
                </div>
                <div class="mx-auto w-full max-w-2xl px-4 py-5 text-center">
                    <p class="font-semibold text-white" x-text="items[i].title"></p>
                    <p class="mt-1 text-sm text-iron" x-show="items[i].text" x-text="items[i].text"></p>
                    <p class="mt-2 text-sm text-teal" x-show="items[i].status || items[i].price" x-text="[items[i].status, items[i].price].filter(Boolean).join(' · ')"></p>
                </div>
            </div>
        </template>
    </div>
</x-layout>
