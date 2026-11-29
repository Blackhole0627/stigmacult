{{--
    Small country flag. Inline SVG because flag emojis do not render on Windows.
    Countries without a drawing yet show their code, so new markets work right away.
--}}
@props(['code'])
@switch(strtoupper($code))
    @case('BR')
        <svg {{ $attributes->merge(['class' => 'h-3.5 w-5 shrink-0 rounded-[2px]']) }} viewBox="0 0 20 14" aria-hidden="true">
            <rect width="20" height="14" fill="#009b3a"/>
            <path d="M10 1.6 18 7l-8 5.4L2 7z" fill="#fedf00"/>
            <circle cx="10" cy="7" r="3.1" fill="#002776"/>
            <path d="M7.1 6.3c1.9-.3 4.1.1 5.8 1.1" stroke="#fff" stroke-width=".5" fill="none"/>
        </svg>
        @break
    @case('PT')
        <svg {{ $attributes->merge(['class' => 'h-3.5 w-5 shrink-0 rounded-[2px]']) }} viewBox="0 0 20 14" aria-hidden="true">
            <rect width="20" height="14" fill="#ff0000"/>
            <rect width="8" height="14" fill="#006600"/>
            <circle cx="8" cy="7" r="2.6" fill="#ffcc00"/>
            <circle cx="8" cy="7" r="1.6" fill="#ff0000"/>
            <rect x="7.1" y="5.9" width="1.8" height="2.2" rx=".3" fill="#fff"/>
        </svg>
        @break
    @default
        <span {{ $attributes->merge(['class' => 'inline-flex h-3.5 w-5 shrink-0 items-center justify-center rounded-[2px] bg-line text-[8px] font-bold text-white']) }} aria-hidden="true">{{ strtoupper($code) }}</span>
@endswitch
