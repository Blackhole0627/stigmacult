@php
    use App\Support\DirectoryUrl;
    $selectedCount = count($termIds) + ($q !== '' ? 1 : 0);
@endphp
<div x-data="{ filters: false }" @keydown.escape.window="filters = false">
    {{-- Heading --}}
    <section class="relative overflow-hidden border-b border-line">
        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(50%_90%_at_90%_0%,#10343a_0%,transparent_70%)] opacity-70"></div>
        <div class="container-page relative py-8 sm:py-12">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-xs text-iron">
                <a href="{{ route('home') }}" class="hover:text-white">{{ __('Home') }}</a>
                <span>/</span>
                <a href="{{ DirectoryUrl::make($type) }}" class="hover:text-white">{{ __('profile_type_plural.'.$type) }}</a>
                @foreach ($location ? $location->lineage() : [] as $place)
                    <span>/</span>
                    <a href="{{ DirectoryUrl::make($type, $place) }}" class="hover:text-white">{{ $place->label() }}</a>
                @endforeach
            </nav>
            <h1 class="display mt-4 text-2xl leading-tight font-semibold sm:text-4xl">{{ $heading }}</h1>
            <p class="mt-3 text-sm text-steel/80" wire:loading.class="opacity-50">
                {{ trans_choice('{0} No profile found|{1} 1 profile|[2,*] :count profiles', $total, ['count' => $total]) }}
                @if ($location)
                    · {{ $location->fullLabel() }}
                @endif
            </p>

            {{-- Type tabs --}}
            <div class="mt-7 flex gap-2 overflow-x-auto pb-1 [scrollbar-width:none]">
                @foreach ($counts as $tabType => $tabCount)
                    <a href="{{ DirectoryUrl::make($tabType, $location) }}"
                       @class(['chip shrink-0 !px-4 !py-2', 'chip-on' => $tabType === $type, 'hover:border-iron' => $tabType !== $type])>
                        {{ __('profile_type_plural.'.$tabType) }}
                        <span class="text-xs text-iron">{{ $tabCount }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <div class="container-page mt-8 grid gap-8 lg:grid-cols-[280px_1fr]">
        {{-- Filters: sidebar on desktop, full-screen sheet on mobile --}}
        <aside class="hidden lg:block" :class="filters && '!block fixed inset-0 z-50 overflow-y-auto bg-ink px-4 pt-4 pb-28'">
            <div class="mb-6 flex items-center justify-between lg:hidden">
                <p class="display text-sm">{{ __('Filters') }}</p>
                <button type="button" @click="filters = false" class="p-2 text-white" aria-label="{{ __('Close') }}">
                    <svg class="size-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>

            <div class="space-y-7 lg:sticky lg:top-24">
                <div>
                    <label class="label" for="q">{{ __('Name') }}</label>
                    <div class="relative">
                        <input id="q" type="search" wire:model.live.debounce.400ms="q" class="input pl-10" placeholder="{{ __('Search by name') }}" maxlength="80">
                        <svg class="pointer-events-none absolute top-3.5 left-3.5 size-4 text-iron" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    </div>
                </div>

                <div>
                    <p class="label">{{ __('Where') }}</p>
                    @if ($countries->count() > 1)
                        <div class="mb-3 flex flex-wrap gap-2" role="radiogroup" aria-label="{{ __('Country') }}">
                            @foreach ($countries as $country)
                                @php($isCountryOn = $location && $location->country_code === $country->country_code)
                                <button type="button" role="radio" aria-checked="{{ $isCountryOn ? 'true' : 'false' }}"
                                        wire:click="{{ $isCountryOn && $location->type === 'country' ? 'clearLocation' : "setLocation('{$country->id}')" }}"
                                        @class(['chip !py-1.5', 'chip-on' => $isCountryOn, 'hover:border-iron' => ! $isCountryOn])>
                                    <x-flag :code="$country->country_code" /> {{ $country->label() }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                    @if ($location && $location->type !== 'country')
                        <div class="chip chip-on w-full justify-between py-2.5">
                            <span class="truncate">{{ $location->fullLabel() }}</span>
                            <button type="button" wire:click="clearLocation" class="text-iron hover:text-white" aria-label="{{ __('Remove') }}">✕</button>
                        </div>
                    @else
                        <x-city-search search="searchPlaces" action="setLocation" :placeholder="__('City, state or district')" />
                    @endif
                </div>

                @foreach ($dimensions as $section)
                    @php($dimension = $section['dimension'])
                    @php($active = collect($section['tree'])->flatten()->filter(fn ($n) => $n instanceof \App\Models\TaxonomyTerm)->pluck('id')->intersect($termIds)->count())
                    <div x-data="{ open: {{ $loop->first || $active ? 'true' : 'false' }} }" class="border-t border-line pt-5">
                        <button type="button" @click="open = !open" class="flex w-full items-center justify-between text-left" :aria-expanded="open">
                            <span class="text-sm font-semibold text-white">
                                @if ($section['role'])
                                    <span class="mb-0.5 block text-[10px] font-normal tracking-[0.2em] text-teal uppercase">{{ $section['role'] }}</span>
                                @endif
                                {{ $dimension->label() }}
                                @if ($active)
                                    <span class="ml-1 rounded-full bg-teal px-1.5 text-[11px] text-ink">{{ $active }}</span>
                                @endif
                            </span>
                            <svg class="size-4 text-iron transition" :class="open && 'rotate-180'" viewBox="0 0 20 20" fill="currentColor"><path d="M5 8l5 5 5-5z"/></svg>
                        </button>
                        <div x-show="open" x-collapse class="mt-4 text-sm">
                            <x-term-tree :nodes="$section['tree']" model="termIds" :live="true" :unit="match ($dimension->key) { 'styles' => __(':n substyles'), 'procedures' => __(':n piercing types'), default => null }" />
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="fixed inset-x-0 bottom-0 border-t border-line bg-ink/95 p-4 backdrop-blur lg:hidden" x-show="filters" x-cloak>
                <button type="button" @click="filters = false" class="btn-primary w-full">
                    {{ trans_choice('{0} No profile found|{1} See 1 profile|[2,*] See :count profiles', $total, ['count' => $total]) }}
                </button>
            </div>
        </aside>

        {{-- Results --}}
        <div class="min-w-0">
            <div class="mb-5 flex flex-wrap items-center gap-2">
                <button type="button" @click="filters = true" class="btn-ghost !py-2 lg:hidden">
                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M7 12h10M10 18h4"/></svg>
                    {{ __('Filters') }}
                    @if ($selectedCount)
                        <span class="rounded-full bg-teal px-1.5 text-[11px] text-ink">{{ $selectedCount }}</span>
                    @endif
                </button>
                @foreach ($terms as $term)
                    <button type="button" wire:click="removeTerm('{{ $term->id }}')" class="chip chip-on hover:border-white" wire:key="active-{{ $term->id }}">
                        {{ $term->label() }} <span class="text-iron">✕</span>
                    </button>
                @endforeach
                @if ($q !== '')
                    <button type="button" wire:click="$set('q', '')" class="chip chip-on hover:border-white">“{{ $q }}” <span class="text-iron">✕</span></button>
                @endif
                @if ($selectedCount)
                    <button type="button" wire:click="clearFilters" class="link px-1 text-sm">{{ __('Clear filters') }}</button>
                @endif
            </div>

            <div wire:loading.class="opacity-60" class="transition-opacity">
                @if ($results->isNotEmpty())
                    <div class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 xl:grid-cols-4">
                        @foreach ($results as $profile)
                            <x-profile-card :profile="$profile" :type="$type" wire:key="p-{{ $profile->id }}" />
                        @endforeach
                    </div>

                    @if ($results->count() < $total)
                        <div class="mt-10 text-center">
                            <button type="button" wire:click="loadMore" class="btn-ghost">{{ __('Show more') }}</button>
                        </div>
                    @endif
                @else
                    <div class="card flex flex-col items-center px-6 py-14 text-center">
                        <x-symbol class="h-10 w-auto text-iron/60" />
                        <p class="mt-5 text-lg text-white">{{ __('No profile found with these filters.') }}</p>
                        <p class="mt-2 max-w-md text-sm text-iron">{{ __('Try removing a filter or searching a nearby city. New professionals join every week.') }}</p>
                        @if ($selectedCount || $location)
                            <div class="mt-6 flex flex-wrap justify-center gap-2">
                                @if ($selectedCount)
                                    <button type="button" wire:click="clearFilters" class="btn-ghost">{{ __('Clear filters') }}</button>
                                @endif
                                @if ($location)
                                    <button type="button" wire:click="clearLocation" class="btn-ghost">{{ __('Search everywhere') }}</button>
                                @endif
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            @if ($popular->isNotEmpty())
                <section class="mt-14">
                    <h2 class="display text-sm text-iron">{{ __('Popular places') }}</h2>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach ($popular as $city)
                            <a href="{{ DirectoryUrl::make($type, $city) }}" class="chip hover:border-teal hover:text-white">
                                {{ $city->label() }} <span class="text-xs text-iron">{{ $city->profiles_count }}</span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </div>
</div>

@script
<script>
    $wire.on('directory-address', ({ url }) => {
        if (url !== window.location.href) {
            history.replaceState(history.state, '', url);
        }
    });
</script>
@endscript
