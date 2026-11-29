@php($isStudio = $profile->isStudio())
<div class="container-page max-w-3xl py-10 sm:py-14">
    <a href="{{ route('dashboard') }}" class="text-sm text-iron hover:text-white">← {{ __('My panel') }}</a>

    <div class="mt-4">
        <p class="text-xs tracking-[0.25em] text-teal uppercase">{{ $profile->name }}</p>
        <h1 class="display mt-1 text-xl">{{ $isStudio ? __('Studio artists') : __('Studios where I work') }}</h1>
        <p class="mt-2 text-sm text-iron">
            {{ $isStudio
                ? __('Invite the tattoo artists and piercers who work at the studio. They show on the studio page once they confirm.')
                : __('Link your profile to the studios where you work. The studio confirms and you show on its page.') }}
        </p>
    </div>

    @if ($flash)
        <div class="mt-6 rounded-lg border border-teal/40 bg-teal-soft px-4 py-3 text-sm text-white">{{ $flash }}</div>
    @endif
    @error('association') <div class="mt-6 rounded-lg border border-red-400/40 bg-red-400/10 px-4 py-3 text-sm text-red-300">{{ $message }}</div> @enderror

    {{-- Search the other side --}}
    <div class="card mt-6 p-5 sm:p-6">
        <label class="label">{{ $isStudio ? __('Find a tattoo artist or piercer') : __('Find a studio') }}</label>
        <x-city-search search="searchCounterparts" action="sendRequest" :placeholder="__('Type the name')" />
        <p class="mt-2 text-xs text-iron">{{ __('Picking a name sends the request.') }}</p>
    </div>

    {{-- Requests to answer --}}
    @if ($incoming->isNotEmpty())
        <section class="mt-8">
            <h2 class="display text-sm">{{ __('Requests to answer') }} <span class="ml-1 rounded-full bg-teal px-1.5 text-[11px] text-ink">{{ $incoming->count() }}</span></h2>
            <div class="mt-3 space-y-3">
                @foreach ($incoming as $link)
                    @php($other = $link->counterpart($profile))
                    <div class="card flex flex-col gap-4 border-teal/40 p-4 sm:flex-row sm:items-center" wire:key="in-{{ $link->id }}">
                        <x-profile-mini :profile="$other" class="flex-1" />
                        <div class="flex gap-2">
                            <button type="button" wire:click="accept({{ $link->id }})" class="btn-primary !py-2">{{ __('Confirm') }}</button>
                            <button type="button" wire:click="decline({{ $link->id }})" class="btn-ghost !py-2">{{ __('Decline') }}</button>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Active links --}}
    <section class="mt-8">
        <h2 class="display text-sm">{{ $isStudio ? __('Artists at the studio') : __('My studios') }}</h2>
        <div class="mt-3 space-y-3">
            @forelse ($active as $link)
                @php($other = $link->counterpart($profile))
                <div class="card flex flex-col gap-4 p-4 sm:flex-row sm:items-center" wire:key="on-{{ $link->id }}">
                    <x-profile-mini :profile="$other" class="flex-1" :since="$link->responded_at" />
                    <button type="button" wire:click="end({{ $link->id }})" wire:confirm="{{ __('End this link? It will no longer show on the profiles.') }}" class="text-sm text-iron hover:text-red-400">{{ __('End link') }}</button>
                </div>
            @empty
                <p class="card px-5 py-6 text-sm text-iron">{{ $isStudio ? __('No artists linked yet.') : __('You are not linked to a studio yet.') }}</p>
            @endforelse
        </div>
    </section>

    {{-- Sent requests --}}
    @if ($outgoing->isNotEmpty())
        <section class="mt-8">
            <h2 class="display text-sm text-iron">{{ __('Waiting for confirmation') }}</h2>
            <div class="mt-3 space-y-3">
                @foreach ($outgoing as $link)
                    <div class="card flex flex-col gap-4 p-4 sm:flex-row sm:items-center" wire:key="out-{{ $link->id }}">
                        <x-profile-mini :profile="$link->counterpart($profile)" class="flex-1" />
                        <button type="button" wire:click="cancel({{ $link->id }})" class="text-sm text-iron hover:text-white">{{ __('Cancel request') }}</button>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- History --}}
    @if ($history->isNotEmpty())
        <section class="mt-8">
            <h2 class="display text-sm text-iron">{{ __('History') }}</h2>
            <ul class="mt-3 divide-y divide-line rounded-2xl border border-line text-sm">
                @foreach ($history as $link)
                    <li class="flex items-center justify-between gap-3 px-4 py-3">
                        <span class="truncate text-steel">{{ $link->counterpart($profile)->name }}</span>
                        <span class="shrink-0 text-xs text-iron">{{ __('association_status.'.$link->status) }} · {{ ($link->ended_at ?? $link->responded_at ?? $link->updated_at)->format('d/m/Y') }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
