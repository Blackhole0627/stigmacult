@props(['section', 'saved' => null, 'target'])
<div class="flex items-center justify-end gap-4 border-t border-line pt-5">
    @if ($saved === $section)
        <span class="text-sm text-teal" wire:key="saved-{{ $section }}">{{ __('Saved') }} ✓</span>
    @endif
    <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="{{ $target }}">{{ __('Save') }}</button>
</div>
