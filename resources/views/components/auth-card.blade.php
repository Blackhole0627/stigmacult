@props(['title'])
<x-layout :title="$title">
    <div class="container-page flex justify-center py-14 sm:py-20">
        <div class="w-full max-w-md">
            <h1 class="display text-xl">{{ $title }}</h1>
            @if (session('status'))
                <div class="mt-6 rounded-lg border border-teal/40 bg-teal-soft px-4 py-3 text-sm text-white">{{ session('status') }}</div>
            @endif
            <div class="mt-8">{{ $slot }}</div>
        </div>
    </div>
</x-layout>
