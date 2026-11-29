{{--
    Typeahead over existing places only (free text never creates a place).
    `search` is the Livewire method that returns matches, `action` the one called with (id, label) when a place is picked.
--}}
@props(['action', 'search' => 'searchCities', 'placeholder' => null, 'disabled' => false])
<div
    x-data="{
        q: '', results: [], open: false, active: 0, loading: false, timer: null,
        search() {
            clearTimeout(this.timer);
            if (this.q.trim().length < 2) { this.results = []; this.open = false; return; }
            this.timer = setTimeout(async () => {
                this.loading = true;
                this.results = await $wire.{{ $search }}(this.q);
                this.loading = false; this.open = true; this.active = 0;
            }, 200);
        },
        pick(r) { if (!r) return; $wire.{{ $action }}(r.id, r.label); this.q = ''; this.results = []; this.open = false; },
    }"
    class="relative"
    @click.outside="open = false"
>
    <input type="text" x-model="q" @input="search()" @focus="open = results.length > 0"
           @keydown.arrow-down.prevent="active = Math.min(active + 1, results.length - 1)"
           @keydown.arrow-up.prevent="active = Math.max(active - 1, 0)"
           @keydown.enter.prevent="pick(results[active])"
           @keydown.escape="open = false"
           class="input" autocomplete="off" role="combobox" :aria-expanded="open"
           placeholder="{{ $placeholder ?? __('Type the city name') }}" @disabled($disabled)>
    <div x-show="loading" x-cloak class="absolute right-3 top-3.5 size-4 animate-spin rounded-full border-2 border-iron border-t-teal"></div>

    <ul x-show="open" x-cloak class="absolute z-30 mt-1 max-h-72 w-full overflow-auto rounded-lg border border-line bg-panel py-1 shadow-2xl" role="listbox">
        <template x-for="(r, i) in results" :key="r.id">
            <li>
                <button type="button" @click="pick(r)" @mouseenter="active = i"
                        :class="i === active ? 'bg-abyss text-white' : ''"
                        class="flex w-full items-center justify-between gap-3 px-3.5 py-2.5 text-left text-sm">
                    <span x-text="r.label"></span>
                    <span x-show="r.hint" x-text="r.hint" class="shrink-0 text-xs text-iron"></span>
                </button>
            </li>
        </template>
        <li x-show="results.length === 0" class="px-3.5 py-2.5 text-sm text-iron">{{ __('No city found. Check the spelling.') }}</li>
    </ul>
</div>
