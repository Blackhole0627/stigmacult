@props(['term', 'model', 'live' => false])
<label {{ $attributes->merge(['class' => 'group cursor-pointer']) }}>
    <input type="checkbox" {{ $live ? 'wire:model.live' : 'wire:model' }}="{{ $model }}" value="{{ $term->id }}" class="peer sr-only">
    <span class="chip select-none transition peer-checked:border-teal peer-checked:bg-teal-soft peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-teal/50 hover:border-iron">
        <svg class="hidden size-3.5 text-teal group-has-[:checked]:block" viewBox="0 0 20 20" fill="currentColor"><path d="M7.6 13.4L4.2 10l-1.4 1.4 4.8 4.8 10-10-1.4-1.4z"/></svg>
        {{ $term->label() }}
    </span>
</label>
