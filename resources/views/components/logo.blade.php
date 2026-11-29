{{-- Horizontal lockup from the brand board: symbol, divider, wordmark. Text version until the final logo files arrive. --}}
@props(['symbol' => true])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 leading-none']) }}>
    @if ($symbol)
        <x-symbol class="h-[1.35em] w-auto text-teal" />
        <span class="h-[1.2em] w-px bg-iron/60"></span>
    @endif
    <span class="inline-flex items-baseline font-display font-bold tracking-[0.06em]">
        <span class="text-steel">STIGMA</span><span class="text-teal">CULT</span><span class="text-[0.7em] font-semibold text-steel">.COM</span>
    </span>
</span>
