@props(['enabled'])
<div x-data="{ open: false }" class="relative" @click.outside="open = false">
    <button type="button" @click="open = !open" class="flex items-center gap-1.5 rounded-md border border-line px-2.5 py-1.5 text-xs uppercase tracking-wider hover:border-teal">
        {{ config('stigmacult.locales.'.app()->getLocale().'.url') }}
        <svg class="size-3" viewBox="0 0 12 12" fill="currentColor"><path d="M2 4l4 4 4-4z"/></svg>
    </button>
    <div x-show="open" x-cloak x-transition class="absolute right-0 mt-2 w-48 overflow-hidden rounded-lg border border-line bg-panel py-1 shadow-xl">
        @foreach ($enabled as $code)
            <a href="{{ route('locale.switch', ['code' => config("stigmacult.locales.$code.url"), 'to' => request()->getRequestUri()]) }}"
               @class(['block px-4 py-2 text-sm hover:bg-abyss', 'text-teal' => $code === app()->getLocale()])>
                {{ config("stigmacult.locales.$code.name") }}
            </a>
        @endforeach
    </div>
</div>
