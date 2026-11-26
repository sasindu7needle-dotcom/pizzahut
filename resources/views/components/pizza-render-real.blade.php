{{--
    Realistic procedural pizza (App\View\Components\PizzaRender with `realistic`).
    Fresh-from-the-oven look: lumpy textured crust, sauce rim, melted cheese
    with toasted blisters, oregano and an oil sheen. Textures come from SVG
    turbulence + lighting filters, so no image assets are needed.
--}}
@php $u = $uid; @endphp
<svg {{ $attributes->merge(['class' => 'block aspect-square']) }}
     viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg"
     role="img" aria-label="{{ $pizza?->name ?? 'Pizza' }}">
    <defs>
        {{-- Crust: golden-brown, darker towards the rim --}}
        <radialGradient id="{{ $u }}-crust" cx="50%" cy="50%" r="50%">
            <stop offset=".76" stop-color="#C9782E"/>
            <stop offset=".82" stop-color="#F2C677"/>
            <stop offset=".88" stop-color="#E9AE58"/>
            <stop offset=".95" stop-color="#C9832F"/>
            <stop offset="1" stop-color="#8E4E18"/>
        </radialGradient>
        <radialGradient id="{{ $u }}-cheese" cx="45%" cy="42%" r="60%">
            <stop offset="0" stop-color="#FBD98A"/>
            <stop offset=".6" stop-color="#F3C35C"/>
            <stop offset="1" stop-color="#E29E36"/>
        </radialGradient>
        <radialGradient id="{{ $u }}-blister">
            <stop offset="0" stop-color="#7A3A0E"/>
            <stop offset=".5" stop-color="#B8641C"/>
            <stop offset="1" stop-color="#E9A443" stop-opacity="0"/>
        </radialGradient>
        <radialGradient id="{{ $u }}-sheen" cx="34%" cy="30%" r="55%">
            <stop offset="0" stop-color="#FFFBE8" stop-opacity=".32"/>
            <stop offset=".45" stop-color="#FFF3C4" stop-opacity=".12"/>
            <stop offset="1" stop-color="#FFF3C4" stop-opacity="0"/>
        </radialGradient>
        <radialGradient id="{{ $u }}-vignette" cx="50%" cy="50%" r="50%">
            <stop offset=".7" stop-color="#000" stop-opacity="0"/>
            <stop offset="1" stop-color="#3A1A05" stop-opacity=".18"/>
        </radialGradient>

        {{-- Bready crust: lumpy edge + baked grain --}}
        <filter id="{{ $u }}-f-crust" x="-5%" y="-5%" width="110%" height="110%">
            <feTurbulence type="fractalNoise" baseFrequency=".035" numOctaves="2" seed="4" result="warp"/>
            <feDisplacementMap in="SourceGraphic" in2="warp" scale="6" xChannelSelector="R" yChannelSelector="G" result="shape"/>
            <feTurbulence type="fractalNoise" baseFrequency=".5" numOctaves="2" seed="11" result="grain"/>
            <feDiffuseLighting in="grain" surfaceScale="1.1" diffuseConstant="1.05" lighting-color="#FFF3DC" result="light">
                <feDistantLight azimuth="225" elevation="65"/>
            </feDiffuseLighting>
            <feComposite in="light" in2="shape" operator="arithmetic" k1="1.12" result="tex"/>
            <feComposite in="tex" in2="shape" operator="in"/>
        </filter>

        {{-- Sauce rim: irregular edge peeking out from under the cheese --}}
        <filter id="{{ $u }}-f-sauce" x="-8%" y="-8%" width="116%" height="116%">
            <feTurbulence type="fractalNoise" baseFrequency=".06" numOctaves="2" seed="7" result="warp"/>
            <feDisplacementMap in="SourceGraphic" in2="warp" scale="9" xChannelSelector="R" yChannelSelector="G"/>
        </filter>

        {{-- Melted cheese: blobby edge + stretchy, glossy texture --}}
        <filter id="{{ $u }}-f-cheese" x="-10%" y="-10%" width="120%" height="120%">
            <feTurbulence type="fractalNoise" baseFrequency=".05" numOctaves="3" seed="21" result="warp"/>
            <feDisplacementMap in="SourceGraphic" in2="warp" scale="15" xChannelSelector="R" yChannelSelector="G" result="shape"/>
            <feTurbulence type="fractalNoise" baseFrequency=".045" numOctaves="2" seed="5" result="grain"/>
            <feDiffuseLighting in="grain" surfaceScale="3" diffuseConstant="1.1" lighting-color="#fff" result="light">
                <feDistantLight azimuth="225" elevation="62"/>
            </feDiffuseLighting>
            <feComposite in="light" in2="shape" operator="arithmetic" k1="1.12" result="tex"/>
            <feSpecularLighting in="grain" surfaceScale="3" specularConstant=".7" specularExponent="30" lighting-color="#FFF6D8" result="spec">
                <feDistantLight azimuth="225" elevation="48"/>
            </feSpecularLighting>
            <feComposite in="spec" in2="shape" operator="in" result="specIn"/>
            <feComposite in="specIn" in2="tex" operator="arithmetic" k2="1" k3="1" result="lit"/>
            <feComposite in="lit" in2="shape" operator="in" result="body"/>
            <feDropShadow in="body" dx="0" dy=".8" stdDeviation=".9" flood-color="#5A1A05" flood-opacity=".5"/>
        </filter>

        {{-- Toppings: roasted tint, surface grain, soft contact shadow --}}
        <filter id="{{ $u }}-f-top" x="-25%" y="-25%" width="150%" height="150%">
            <feColorMatrix in="SourceGraphic" type="matrix"
                           values=".88 .06 0 0 .01  .02 .8 .02 0 0  0 .04 .7 0 0  0 0 0 1 0" result="tint"/>
            <feTurbulence type="fractalNoise" baseFrequency=".35" numOctaves="2" seed="3" result="grain"/>
            <feDiffuseLighting in="grain" surfaceScale="1.4" diffuseConstant="1.15" lighting-color="#fff" result="light">
                <feDistantLight azimuth="225" elevation="62"/>
            </feDiffuseLighting>
            <feComposite in="light" in2="tint" operator="arithmetic" k1="1.08" result="tex"/>
            <feComposite in="tex" in2="SourceGraphic" operator="in" result="body"/>
            <feDropShadow in="body" dx=".4" dy="1.4" stdDeviation="1.3" flood-color="#3B1204" flood-opacity=".6"/>
        </filter>

        <filter id="{{ $u }}-f-soft" x="-50%" y="-50%" width="200%" height="200%">
            <feGaussianBlur stdDeviation=".6"/>
        </filter>
        <filter id="{{ $u }}-f-shadow" x="-20%" y="-20%" width="140%" height="140%">
            <feGaussianBlur stdDeviation="3"/>
        </filter>

        <clipPath id="{{ $u }}-clip-inner"><circle cx="100" cy="100" r="74"/></clipPath>
    </defs>

    {{-- Cast shadow on the board --}}
    <circle cx="101" cy="104" r="95" fill="#1A0A02" opacity=".55" filter="url(#{{ $u }}-f-shadow)"/>

    {{-- Crust --}}
    <circle cx="100" cy="100" r="95" fill="url(#{{ $u }}-crust)" filter="url(#{{ $u }}-f-crust)"/>
    {{-- Raised inner lip catching the light --}}
    <circle cx="100" cy="100" r="83" fill="none" stroke="#FFE0A0" stroke-opacity=".45" stroke-width="3" filter="url(#{{ $u }}-f-soft)"/>
    {{-- Charred crust spots --}}
    <g fill="#5A2C0C" filter="url(#{{ $u }}-f-soft)">
        <ellipse cx="22" cy="78" rx="4.5" ry="2.4" opacity=".55" transform="rotate(72 22 78)"/>
        <ellipse cx="152" cy="24" rx="5" ry="2.2" opacity=".5" transform="rotate(35 152 24)"/>
        <ellipse cx="186" cy="112" rx="3.8" ry="2" opacity=".55" transform="rotate(95 186 112)"/>
        <ellipse cx="88" cy="188" rx="4.4" ry="2.2" opacity=".5" transform="rotate(5 88 188)"/>
        <ellipse cx="36" cy="154" rx="3.4" ry="1.9" opacity=".45" transform="rotate(130 36 154)"/>
        <ellipse cx="60" cy="18" rx="3" ry="1.6" opacity=".4" transform="rotate(-20 60 18)"/>
        <ellipse cx="170" cy="160" rx="3.6" ry="1.8" opacity=".45" transform="rotate(48 170 160)"/>
    </g>

    {{-- Sauce rim --}}
    <circle cx="100" cy="100" r="78" fill="#A8200E" filter="url(#{{ $u }}-f-sauce)"/>
    <circle cx="100" cy="100" r="78" fill="none" stroke="#6E1206" stroke-opacity=".5" stroke-width="2" filter="url(#{{ $u }}-f-sauce)"/>

    {{-- Melted cheese --}}
    <circle cx="100" cy="100" r="71" fill="url(#{{ $u }}-cheese)" filter="url(#{{ $u }}-f-cheese)"/>

    {{-- A few sauce pools showing through the cheese --}}
    <g fill="#B8301A" opacity=".75" filter="url(#{{ $u }}-f-soft)">
        <ellipse cx="62" cy="128" rx="5" ry="3" transform="rotate(30 62 128)"/>
        <ellipse cx="138" cy="70" rx="4" ry="2.6" transform="rotate(-20 138 70)"/>
        <ellipse cx="118" cy="146" rx="3.4" ry="2.2"/>
    </g>

    {{-- Toasted blisters --}}
    <g clip-path="url(#{{ $u }}-clip-inner)">
        @foreach ($blisters as $b)
            <ellipse cx="{{ $b['x'] }}" cy="{{ $b['y'] }}" rx="{{ $b['rx'] }}" ry="{{ $b['ry'] }}" opacity="{{ $b['o'] }}"
                     fill="url(#{{ $u }}-blister)" transform="rotate({{ $b['rot'] }} {{ $b['x'] }} {{ $b['y'] }})"/>
        @endforeach
    </g>

    {{-- Toppings --}}
    <g filter="url(#{{ $u }}-f-top)">
        @foreach ($placed as $t)
            <image href="{{ $t['href'] }}" x="{{ $t['x'] }}" y="{{ $t['y'] }}" width="{{ $t['size'] }}" height="{{ $t['size'] }}"
                   transform="rotate({{ $t['rot'] }} {{ $t['x'] + $t['size'] / 2 }} {{ $t['y'] + $t['size'] / 2 }})"/>
        @endforeach
    </g>

    {{-- Melted cheese strands draping over the toppings --}}
    <g fill="#F8D886" opacity=".55" filter="url(#{{ $u }}-f-soft)">
        @foreach ($placed as $i => $t)
            @if ($i % 2 === 0)
                @php $cx = $t['x'] + $t['size'] * .5; $cy = $t['y'] + $t['size'] * .5; @endphp
                <ellipse cx="{{ $cx + ($i % 3 - 1) * 4 }}" cy="{{ $cy + 6 }}" rx="{{ 5 + $i % 4 }}" ry="2" transform="rotate({{ $i * 37 % 180 }} {{ $cx }} {{ $cy }})"/>
            @endif
        @endforeach
    </g>

    {{-- Oregano --}}
    <g>
        @foreach ($herbs as $h)
            <rect x="{{ $h['x'] }}" y="{{ $h['y'] }}" width="{{ $h['w'] }}" height="{{ round($h['w'] * .55, 2) }}" rx=".2"
                  fill="{{ $h['dark'] ? '#2E3F14' : '#556B22' }}" opacity=".85"
                  transform="rotate({{ $h['rot'] }} {{ $h['x'] }} {{ $h['y'] }})"/>
        @endforeach
    </g>

    {{-- Oil sheen + edge darkening --}}
    <circle cx="100" cy="100" r="80" fill="url(#{{ $u }}-sheen)" style="mix-blend-mode:screen"/>
    <circle cx="100" cy="100" r="96" fill="url(#{{ $u }}-vignette)"/>

    {{ $slot }}
</svg>
