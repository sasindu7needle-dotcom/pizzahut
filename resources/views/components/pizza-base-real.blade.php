{{--
    Realistic EMPTY pizza for the game board: hand-stretched crust + tomato
    sauce, no cheese/toppings (those are what the player catches).
    Rendered standalone and embedded as a data-URI <img> (see play.blade.php),
    so IDs don't need to be unique and the filters are rasterised once.
    Sauce radius is 82/200 — must match SAUCE_RADIUS in resources/js/game/Pizza.js.
--}}
@php
    $herbs = [];
    for ($i = 0; $i < 46; $i++) {
        $a = $i * 2.39996 + 0.9;
        $r = 74 * sqrt(($i + 0.4) / 46);
        $herbs[] = [
            'x' => round(100 + $r * cos($a), 1),
            'y' => round(100 + $r * sin($a), 1),
            'w' => round(1 + ($i * 7 % 4) * 0.4, 2),
            'rot' => $i * 67 % 180,
            'dark' => $i % 3 === 0,
        ];
    }
    $chunks = [];
    for ($i = 0; $i < 22; $i++) {
        $a = $i * 2.39996 + 2.4;
        $r = 70 * sqrt(($i + 0.5) / 22);
        $chunks[] = [
            'x' => round(100 + $r * cos($a), 1),
            'y' => round(100 + $r * sin($a), 1),
            'rx' => round(2 + ($i * 5 % 4) * 0.8, 1),
            'ry' => round(1.4 + ($i * 3 % 3) * 0.6, 1),
            'rot' => $i * 41 % 180,
        ];
    }
@endphp
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200" width="800" height="800">
    <defs>
        {{-- Dough: pale golden centre of the rim, toasted outer edge --}}
        <radialGradient id="crust" cx="50%" cy="50%" r="50%">
            <stop offset=".78" stop-color="#D08A3C"/>
            <stop offset=".84" stop-color="#F4CF8A"/>
            <stop offset=".9" stop-color="#EDB866"/>
            <stop offset=".96" stop-color="#CF8B38"/>
            <stop offset="1" stop-color="#94531C"/>
        </radialGradient>
        {{-- Tomato sauce: deeper at the edge, brighter where it's spread thin --}}
        <radialGradient id="sauce" cx="46%" cy="42%" r="58%">
            <stop offset="0" stop-color="#D23A22"/>
            <stop offset=".55" stop-color="#B9291A"/>
            <stop offset="1" stop-color="#8E1A0E"/>
        </radialGradient>
        <radialGradient id="sheen" cx="34%" cy="30%" r="55%">
            <stop offset="0" stop-color="#FFE9D6" stop-opacity=".28"/>
            <stop offset=".5" stop-color="#FFD9C0" stop-opacity=".08"/>
            <stop offset="1" stop-color="#FFD9C0" stop-opacity="0"/>
        </radialGradient>
        <radialGradient id="vignette" cx="50%" cy="50%" r="50%">
            <stop offset=".72" stop-color="#000" stop-opacity="0"/>
            <stop offset="1" stop-color="#3A1A05" stop-opacity=".2"/>
        </radialGradient>

        {{-- Lumpy, bready crust with baked grain --}}
        <filter id="f-crust" x="-5%" y="-5%" width="110%" height="110%">
            <feTurbulence type="fractalNoise" baseFrequency=".035" numOctaves="2" seed="4" result="warp"/>
            <feDisplacementMap in="SourceGraphic" in2="warp" scale="6" xChannelSelector="R" yChannelSelector="G" result="shape"/>
            <feTurbulence type="fractalNoise" baseFrequency=".55" numOctaves="2" seed="11" result="grain"/>
            <feDiffuseLighting in="grain" surfaceScale="1.2" diffuseConstant="1.05" lighting-color="#FFF3DC" result="light">
                <feDistantLight azimuth="225" elevation="65"/>
            </feDiffuseLighting>
            <feComposite in="light" in2="shape" operator="arithmetic" k1="1.12" result="tex"/>
            <feComposite in="tex" in2="shape" operator="in"/>
        </filter>

        {{-- Sauce: ladled edge + chunky, glossy tomato texture --}}
        <filter id="f-sauce" x="-8%" y="-8%" width="116%" height="116%">
            <feTurbulence type="fractalNoise" baseFrequency=".06" numOctaves="2" seed="7" result="warp"/>
            <feDisplacementMap in="SourceGraphic" in2="warp" scale="8" xChannelSelector="R" yChannelSelector="G" result="shape"/>
            <feTurbulence type="fractalNoise" baseFrequency=".07" numOctaves="3" seed="9" result="grain"/>
            <feDiffuseLighting in="grain" surfaceScale="1.1" diffuseConstant="1" lighting-color="#fff" result="light">
                <feDistantLight azimuth="225" elevation="62"/>
            </feDiffuseLighting>
            {{-- subtle relief: mostly the sauce colour, a little lighting --}}
            <feComposite in="light" in2="shape" operator="arithmetic" k1=".5" k3=".6" result="tex"/>
            <feSpecularLighting in="grain" surfaceScale="1.1" specularConstant=".35" specularExponent="28" lighting-color="#FFD8C4" result="spec">
                <feDistantLight azimuth="225" elevation="42"/>
            </feSpecularLighting>
            <feComposite in="spec" in2="shape" operator="in" result="specIn"/>
            <feComposite in="specIn" in2="tex" operator="arithmetic" k2=".6" k3="1" result="lit"/>
            <feComposite in="lit" in2="shape" operator="in"/>
        </filter>

        <filter id="f-soft" x="-50%" y="-50%" width="200%" height="200%">
            <feGaussianBlur stdDeviation=".6"/>
        </filter>
        <filter id="f-shadow" x="-20%" y="-20%" width="140%" height="140%">
            <feGaussianBlur stdDeviation="3"/>
        </filter>
        <clipPath id="clip-sauce"><circle cx="100" cy="100" r="80"/></clipPath>
    </defs>

    {{-- Cast shadow on the board --}}
    <circle cx="101" cy="104" r="95" fill="#1A0A02" opacity=".55" filter="url(#f-shadow)"/>

    {{-- Crust --}}
    <circle cx="100" cy="100" r="95" fill="url(#crust)" filter="url(#f-crust)"/>
    <circle cx="100" cy="100" r="86" fill="none" stroke="#FFE3A8" stroke-opacity=".45" stroke-width="3" filter="url(#f-soft)"/>
    <g fill="#6A3410" filter="url(#f-soft)">
        <ellipse cx="22" cy="78" rx="4.5" ry="2.2" opacity=".45" transform="rotate(72 22 78)"/>
        <ellipse cx="152" cy="24" rx="5" ry="2" opacity=".4" transform="rotate(35 152 24)"/>
        <ellipse cx="186" cy="112" rx="3.8" ry="1.9" opacity=".45" transform="rotate(95 186 112)"/>
        <ellipse cx="88" cy="188" rx="4.4" ry="2" opacity=".4" transform="rotate(5 88 188)"/>
        <ellipse cx="36" cy="154" rx="3.4" ry="1.8" opacity=".35" transform="rotate(130 36 154)"/>
        <ellipse cx="170" cy="160" rx="3.6" ry="1.7" opacity=".38" transform="rotate(48 170 160)"/>
    </g>

    {{-- Tomato sauce, spread to the inner lip --}}
    <circle cx="100" cy="100" r="82" fill="url(#sauce)" filter="url(#f-sauce)"/>
    <circle cx="100" cy="100" r="82" fill="none" stroke="#6E1206" stroke-opacity=".45" stroke-width="1.6" filter="url(#f-sauce)"/>

    {{-- Spoon-spread swirl marks + tomato pulp --}}
    <g clip-path="url(#clip-sauce)" filter="url(#f-soft)">
        <path d="M100 100 m-58 0 a58 58 0 1 0 116 0 a58 58 0 1 0 -116 0" fill="none" stroke="#E35A3C" stroke-opacity=".22" stroke-width="5"/>
        <path d="M100 100 m-34 0 a34 34 0 1 0 68 0 a34 34 0 1 0 -68 0" fill="none" stroke="#8E1C0E" stroke-opacity=".2" stroke-width="4"/>
        @foreach ($chunks as $c)
            <ellipse cx="{{ $c['x'] }}" cy="{{ $c['y'] }}" rx="{{ $c['rx'] }}" ry="{{ $c['ry'] }}"
                     fill="#7E180B" opacity=".45" transform="rotate({{ $c['rot'] }} {{ $c['x'] }} {{ $c['y'] }})"/>
        @endforeach
    </g>

    {{-- Oregano flecks --}}
    <g>
        @foreach ($herbs as $h)
            <rect x="{{ $h['x'] }}" y="{{ $h['y'] }}" width="{{ $h['w'] }}" height="{{ round($h['w'] * .55, 2) }}" rx=".2"
                  fill="{{ $h['dark'] ? '#2E3F14' : '#556B22' }}" opacity=".8"
                  transform="rotate({{ $h['rot'] }} {{ $h['x'] }} {{ $h['y'] }})"/>
        @endforeach
    </g>

    {{-- Glossy sheen + edge darkening --}}
    <circle cx="100" cy="100" r="82" fill="url(#sheen)"/>
    <circle cx="100" cy="100" r="96" fill="url(#vignette)"/>
</svg>
