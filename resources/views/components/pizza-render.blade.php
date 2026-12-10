{{-- Procedural pizza. See App\View\Components\PizzaRender. --}}
<svg {{ $attributes->merge(['class' => 'block aspect-square']) }}
     viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg"
     role="img" aria-label="{{ $pizza?->name ?? 'Pizza' }}">
    <defs>
        <radialGradient id="{{ $uid }}-crust" cx="50%" cy="45%" r="55%">
            <stop offset=".80" stop-color="{{ $baked ? '#C98A3F' : '#F0D3A0' }}"/>
            <stop offset=".93" stop-color="{{ $baked ? '#A9662A' : '#E6BE82' }}"/>
            <stop offset="1" stop-color="{{ $baked ? '#7E4718' : '#CFA064' }}"/>
        </radialGradient>
        <radialGradient id="{{ $uid }}-sauce" cx="45%" cy="40%" r="65%">
            <stop offset="0" stop-color="#E8432C"/>
            <stop offset=".75" stop-color="#C8281A"/>
            <stop offset="1" stop-color="#9E1C10"/>
        </radialGradient>
        <filter id="{{ $uid }}-shadow" x="-20%" y="-20%" width="140%" height="140%">
            @if ($baked)
                {{-- Slightly darker, roasted toppings with a glossy shadow --}}
                <feColorMatrix type="matrix" values=".86 0 0 0 .02  0 .8 0 0 0  0 0 .74 0 0  0 0 0 1 0"/>
            @endif
            <feDropShadow dx="0" dy="1.2" stdDeviation="1.2" flood-color="#000" flood-opacity=".45"/>
        </filter>
        <radialGradient id="{{ $uid }}-bubble">
            <stop offset=".45" stop-color="#FFE7A0"/>
            <stop offset=".8" stop-color="#E0A43A"/>
            <stop offset="1" stop-color="#9C5A1C"/>
        </radialGradient>
    </defs>

    @if ($baseHref)
    {{-- Same empty pizza as the game board (photo or realistic drawn base) --}}
    <clipPath id="{{ $uid }}-base"><circle cx="100" cy="100" r="98"/></clipPath>
    <image href="{{ $baseHref }}" x="0" y="0" width="200" height="200" preserveAspectRatio="xMidYMid slice" clip-path="url(#{{ $uid }}-base)"/>
    @if ($baked)
        {{-- Oven: melted cheese, golden bubbles and a toasted crust over the base --}}
        <circle cx="100" cy="100" r="96" fill="none" stroke="#6B3410" stroke-opacity=".35" stroke-width="8"/>
        <filter id="{{ $uid }}-melt" x="-20%" y="-20%" width="140%" height="140%">
            <feTurbulence type="fractalNoise" baseFrequency=".07" numOctaves="2" seed="21" result="warp"/>
            <feDisplacementMap in="SourceGraphic" in2="warp" scale="10" xChannelSelector="R" yChannelSelector="G" result="shape"/>
            <feGaussianBlur in="shape" stdDeviation="1.6"/>
        </filter>
        <g fill="#F8CF6A" opacity=".62" filter="url(#{{ $uid }}-melt)">
            @foreach ($cheese as $c)
                <ellipse cx="{{ $c['x'] }}" cy="{{ $c['y'] }}" rx="{{ $c['rx'] }}" ry="{{ $c['ry'] }}" transform="rotate({{ $c['rot'] }} {{ $c['x'] }} {{ $c['y'] }})"/>
            @endforeach
        </g>
        <g opacity=".6">
            @foreach ($bubbles as $b)
                <circle cx="{{ $b['x'] }}" cy="{{ $b['y'] }}" r="{{ $b['r'] }}" fill="url(#{{ $uid }}-bubble)"/>
            @endforeach
        </g>
    @endif
    @else
    {{-- Crust --}}
    <circle cx="100" cy="102" r="97" fill="#000" opacity=".35"/>
    <circle cx="100" cy="100" r="96" fill="url(#{{ $uid }}-crust)"/>
    <circle cx="100" cy="100" r="89" fill="none" stroke="#fff" stroke-opacity=".18" stroke-width="2"/>
    <g fill="{{ $baked ? '#6B3A12' : '#C99A5C' }}" opacity=".45">
        <circle cx="30" cy="62" r="1.6"/><circle cx="160" cy="40" r="1.4"/><circle cx="178" cy="120" r="1.6"/>
        <circle cx="120" cy="186" r="1.4"/><circle cx="40" cy="160" r="1.5"/><circle cx="96" cy="10" r="1.3"/>
    </g>

    {{-- Sauce with swirl --}}
    <circle cx="100" cy="100" r="82" fill="url(#{{ $uid }}-sauce)"/>
    <path d="{{ $swirl }}" fill="none" stroke="#8E140B" stroke-opacity=".35" stroke-width="3" stroke-linecap="round"/>
    <path d="{{ $swirl }}" fill="none" stroke="#FF7A5C" stroke-opacity=".18" stroke-width="1.2" stroke-linecap="round" transform="translate(1.5 -1.5)"/>

    {{-- Cheese --}}
    <g fill="{{ $baked ? '#F5C24A' : '#FFF4CF' }}" opacity="{{ $baked ? '.92' : '.38' }}">
        @foreach ($cheese as $c)
            <ellipse cx="{{ $c['x'] }}" cy="{{ $c['y'] }}" rx="{{ $c['rx'] }}" ry="{{ $c['ry'] }}" transform="rotate({{ $c['rot'] }} {{ $c['x'] }} {{ $c['y'] }})"/>
        @endforeach
    </g>

    @if ($baked)
        {{-- Golden bubbles where the cheese browned --}}
        <g opacity=".85">
            @foreach ($bubbles as $b)
                <circle cx="{{ $b['x'] }}" cy="{{ $b['y'] }}" r="{{ $b['r'] }}" fill="url(#{{ $uid }}-bubble)"/>
            @endforeach
        </g>
        {{-- Charred crust blisters --}}
        <g fill="#4A260C" opacity=".55">
            <ellipse cx="22" cy="80" rx="4" ry="2.4" transform="rotate(70 22 80)"/>
            <ellipse cx="150" cy="24" rx="4.5" ry="2.2" transform="rotate(35 150 24)"/>
            <ellipse cx="184" cy="110" rx="3.6" ry="2" transform="rotate(95 184 110)"/>
            <ellipse cx="88" cy="186" rx="4.2" ry="2.2" transform="rotate(5 88 186)"/>
            <ellipse cx="38" cy="150" rx="3.2" ry="1.9" transform="rotate(130 38 150)"/>
        </g>
    @endif
    @endif

    {{-- Toppings --}}
    <g filter="url(#{{ $uid }}-shadow)">
        @foreach ($placed as $t)
            <image href="{{ $t['href'] }}" x="{{ $t['x'] }}" y="{{ $t['y'] }}" width="{{ $t['size'] }}" height="{{ $t['size'] }}"
                   transform="rotate({{ $t['rot'] }} {{ $t['x'] + $t['size'] / 2 }} {{ $t['y'] + $t['size'] / 2 }})"/>
        @endforeach
    </g>

    {{ $slot }}
</svg>
