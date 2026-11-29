{{--
    Search / home card. The picture is the first portfolio piece when there is one
    (the work sells the artist), otherwise the profile photo.
    `type` is the directory the card is shown in: a tattoo artist who also pierces
    shows piercings in the piercer search and styles in the tattoo search.
--}}
@props(['profile', 'type' => null])
@php
    $work = $profile->relationLoaded('featuredWork') ? $profile->featuredWork : null;
    $picture = $work?->images->first()?->thumbUrl() ?? $profile->avatarUrl();
    $tagType = $type && $profile->hasType($type) ? $type : $profile->type;
    $mainKey = config('stigmacult.signup_dimension.'.$tagType);
    $tags = $profile->relationLoaded('terms')
        ? $profile->terms->filter(fn ($t) => $t->relationLoaded('dimension') && $t->dimension?->entity === $tagType && $t->dimension->key === $mainKey)->take(2)
        : collect();
@endphp
<a href="{{ $profile->publicUrl() }}" {{ $attributes->merge(['class' => 'group card relative block overflow-hidden transition hover:-translate-y-0.5 hover:border-teal/60']) }}>
    <div class="relative aspect-[4/5] overflow-hidden bg-abyss">
        @if ($picture)
            <img src="{{ $picture }}" alt="{{ $profile->name }}" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-[1.04]">
        @else
            <x-placeholder :name="$profile->name" />
        @endif
        <div class="pointer-events-none absolute inset-x-0 bottom-0 h-2/5 bg-gradient-to-t from-ink/90 to-transparent"></div>

        @if ($work && $profile->avatarUrl())
            <img src="{{ $profile->avatarUrl() }}" alt="" loading="lazy" class="absolute bottom-3 left-3 size-9 rounded-full border-2 border-ink object-cover">
        @endif
    </div>
    <div class="p-3 sm:p-4">
        <p class="truncate font-semibold text-white">{{ $profile->name }}</p>
        <p class="mt-0.5 flex items-center gap-1 truncate text-xs text-iron">
            <svg class="size-3.5 shrink-0 text-teal" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 21s-7-6.1-7-11a7 7 0 1 1 14 0c0 4.9-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
            <span class="truncate">{{ $profile->baseLocation?->label() }}</span>
        </p>
        @if ($tags->isNotEmpty())
            <div class="mt-2.5 flex flex-wrap gap-1.5">
                @foreach ($tags as $tag)
                    <span class="truncate rounded-full bg-teal-soft px-2 py-0.5 text-[11px] text-teal">{{ $tag->label() }}</span>
                @endforeach
            </div>
        @endif
    </div>
</a>
