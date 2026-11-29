{{-- Picture placeholder in the brand style: dark gradient, faint symbol watermark and the initial. --}}
@props(['name' => '', 'size' => 'text-4xl'])
<div {{ $attributes->merge(['class' => 'relative flex size-full items-center justify-center overflow-hidden bg-[radial-gradient(90%_80%_at_30%_10%,#10343a_0%,#0b0d0e_60%)]']) }}>
    <x-symbol class="absolute -right-[12%] -bottom-[10%] h-[75%] w-auto text-teal/[0.07]" />
    <span class="relative font-display {{ $size }} text-steel/70">{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</span>
</div>
