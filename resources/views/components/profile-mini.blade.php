{{-- Small profile row: photo, name, type and city. Links to the public page when it is public. --}}
@props(['profile', 'since' => null])
<div {{ $attributes->merge(['class' => 'flex min-w-0 items-center gap-3']) }}>
    <div class="size-12 shrink-0 overflow-hidden rounded-xl bg-abyss">
        @if ($profile->avatarUrl())
            <img src="{{ $profile->avatarUrl() }}" alt="" class="size-full object-cover" loading="lazy">
        @else
            <x-placeholder :name="$profile->name" size="text-base" />
        @endif
    </div>
    <div class="min-w-0">
        <a href="{{ $profile->publicUrl() }}" target="_blank" class="block truncate font-semibold text-white hover:text-teal">{{ $profile->name }}</a>
        <p class="truncate text-xs text-iron">
            {{ $profile->typeLabel() }}@if ($profile->baseLocation) · {{ $profile->baseLocation->label() }}@endif
            @if ($since) · {{ __('since :date', ['date' => $since->format('m/Y')]) }}@endif
        </p>
    </div>
</div>
