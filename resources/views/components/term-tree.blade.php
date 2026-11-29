{{--
    Checkbox tree for one master base dimension. One single component per dimension
    (rule V5.4-001): families expand to show their sub-items. Ticking a family is
    enough; sub-items are optional and can be ticked alone (rule IMP-004).
    `unit` names the sub-items on the expand button, e.g. ":n substyles".
--}}
@props(['nodes', 'model', 'live' => false, 'unit' => null])
@php($wireModel = $live ? 'wire:model.live' : 'wire:model')
<div class="space-y-2">
    @foreach ($nodes as $node)
        @php($term = $node['term'])
        @if (count($node['children']))
            <div x-data="{ open: false }" class="rounded-xl border border-line bg-abyss/60">
                <div class="flex items-center gap-3 px-3.5 py-3">
                    <label class="flex min-w-0 flex-1 cursor-pointer items-center gap-3">
                        <input type="checkbox" {{ $wireModel }}="{{ $model }}" value="{{ $term->id }}" class="size-5 shrink-0 accent-teal">
                        <span class="min-w-0">
                            <span class="block font-medium text-white">{{ $term->label() }}</span>
                            <span class="block truncate text-xs text-iron" x-show="!open">{{ collect($node['children'])->take(3)->map(fn ($child) => $child['term']->label())->implode(', ') }}{{ count($node['children']) > 3 ? '…' : '' }}</span>
                        </span>
                    </label>
                    <button type="button" @click="open = !open" :aria-expanded="open"
                            :class="open ? 'border-teal bg-teal text-ink' : 'border-teal/50 text-teal hover:bg-teal-soft'"
                            class="flex shrink-0 items-center gap-1 rounded-full border px-2.5 py-1.5 text-xs font-semibold transition">
                        <span>{{ str_replace(':n', count($node['children']), $unit ?? __(':n options')) }}</span>
                        <svg class="size-4 transition" :class="open && 'rotate-180'" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5 8l5 5 5-5z"/></svg>
                    </button>
                </div>
                <div x-show="open" x-collapse x-cloak class="border-t border-line px-3.5 py-3">
                    <div class="flex flex-wrap gap-2">
                        @foreach ($node['children'] as $child)
                            <x-term-chip :term="$child['term']" :model="$model" :live="$live" />
                            @foreach ($child['children'] as $grand)
                                <x-term-chip :term="$grand['term']" :model="$model" :live="$live" class="ml-3" />
                            @endforeach
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    @endforeach

    @php($leaves = collect($nodes)->filter(fn ($n) => count($n['children']) === 0))
    @if ($leaves->isNotEmpty())
        <div class="flex flex-wrap gap-2 pt-1">
            @foreach ($leaves as $node)
                <x-term-chip :term="$node['term']" :model="$model" :live="$live" />
            @endforeach
        </div>
    @endif
</div>
