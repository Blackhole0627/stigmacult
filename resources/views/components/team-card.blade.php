{{--
    A studio's professional: photo, name, category and main styles (tattoo artists)
    or specialties (body piercers), read from the professional's own profile.
    The whole card links to the professional's public page.
--}}
@props(['profile'])
@php
    $highlightDimension = $profile->type === 'body_piercer' ? 'specialties' : 'styles';
    // Entity too: a combined profile has "specialties" for both of its roles.
    $highlights = $profile->terms
        ->filter(fn ($term) => $term->dimension?->entity === $profile->type && $term->dimension->key === $highlightDimension)
        ->take(4)
        ->map(fn ($term) => $term->label());
@endphp
<a href="{{ $profile->publicUrl() }}" {{ $attributes->merge(['class' => 'group card flex gap-4 p-4 transition hover:border-teal/60']) }}>
    <div class="size-20 shrink-0 overflow-hidden rounded-xl bg-abyss sm:size-24">
        @if ($profile->avatarUrl())
            <img src="{{ $profile->avatarUrl() }}" alt="{{ $profile->name }}" class="size-full object-cover transition duration-500 group-hover:scale-105" loading="lazy">
        @else
            <x-placeholder :name="$profile->name" />
        @endif
    </div>
    <div class="min-w-0 flex-1">
        <p class="text-[11px] tracking-[0.2em] text-teal uppercase">{{ $profile->typeLabel() }}</p>
        <p class="mt-0.5 truncate font-semibold text-white group-hover:text-teal">{{ $profile->name }}</p>
        @if ($highlights->isNotEmpty())
            <div class="mt-2 flex flex-wrap gap-1.5">
                @foreach ($highlights as $label)
                    <span class="rounded-full border border-line px-2 py-0.5 text-[11px] text-steel">{{ $label }}</span>
                @endforeach
            </div>
        @endif
        <p class="mt-2 text-xs text-iron transition group-hover:text-teal">{{ __('See profile') }} →</p>
    </div>
</a>
