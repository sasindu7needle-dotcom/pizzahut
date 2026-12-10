{{-- Single pizza slice illustration (winner reward). Size it with a width class. --}}
<svg {{ $attributes->merge(['class' => 'pizza-slice']) }} viewBox="0 0 120 130" aria-hidden="true">
    {{-- crust --}}
    <path d="M10 22 Q60 -6 110 22 L104 34 Q60 10 16 34 Z" fill="#C9822E"/>
    <path d="M12 24 Q60 0 108 24" fill="none" stroke="#E8A64A" stroke-width="4" stroke-linecap="round"/>
    {{-- cheese body --}}
    <path d="M16 32 Q60 8 104 32 L62 124 Q60 128 58 124 Z" fill="#FFC93C"/>
    <path d="M16 32 Q60 8 104 32 L98 44 Q60 22 22 44 Z" fill="#FFB020" opacity=".55"/>
    {{-- cheese drips --}}
    <path d="M34 66 q3 14 7 0" fill="#FFC93C"/>
    <path d="M80 70 q3 12 6 0" fill="#FFC93C"/>
    {{-- toppings --}}
    <circle cx="44" cy="44" r="9" fill="#D6352B"/><circle cx="44" cy="44" r="9" fill="none" stroke="#A9231B" stroke-width="2"/>
    <circle cx="76" cy="48" r="8" fill="#D6352B"/><circle cx="76" cy="48" r="8" fill="none" stroke="#A9231B" stroke-width="2"/>
    <circle cx="60" cy="78" r="7" fill="#D6352B"/><circle cx="60" cy="78" r="7" fill="none" stroke="#A9231B" stroke-width="2"/>
    <ellipse cx="58" cy="56" rx="4" ry="2.5" fill="#2F7D32" transform="rotate(-30 58 56)"/>
    <ellipse cx="66" cy="100" rx="3.5" ry="2.2" fill="#2F7D32" transform="rotate(25 66 100)"/>
    <circle cx="86" cy="36" r="3" fill="#2B2B2B"/><circle cx="34" cy="38" r="3" fill="#2B2B2B"/>
    {{-- shine --}}
    <path d="M30 36 Q50 26 70 28" fill="none" stroke="#fff" stroke-opacity=".45" stroke-width="3" stroke-linecap="round"/>
</svg>
