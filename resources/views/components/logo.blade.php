{{--
    The client's logo (transparent, cut from the logo file). `tagline` adds the
    "Mod · Body Art · Culture" line; the header uses the lockup without it.
    Set the height with a class (h-6, h-8...).
--}}
@props(['tagline' => false])
@if ($tagline)
    <img src="{{ asset('images/brand/logo.png') }}" width="1200" height="133" alt="STIGMACULT" {{ $attributes->merge(['class' => 'w-auto']) }}>
@else
    <img src="{{ asset('images/brand/logo-header.webp') }}" width="960" height="90" alt="STIGMACULT" {{ $attributes->merge(['class' => 'w-auto']) }}>
@endif
