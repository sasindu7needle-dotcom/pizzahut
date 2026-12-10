{{--
    Oven cinematic (GSAP timeline in resources/js/oven/OvenScene.js).

    The scene is one 1000×1100 "stage" that scales to fit the screen, so the
    SVG oven and the HTML pizza share a single coordinate system:
      back layer  (z10)  chimney, dome body, glowing chamber + fire
      pizza/peel  (z15 inside the oven, z30 in front of it)
      front layer (z20)  brick face with the mouth cut out, plaque, fire slot
      door        (z25)  hinged iron door
--}}
@php
    $options = [
        'resultUrl' => route('result', $session),
        'bakeSeconds' => $bakeSeconds,
        'pizzaName' => $pizza->name,
        'sounds' => $sounds,
        'messages' => ['Melting the cheese…', 'Crisping the crust…', 'Almost ready…'],
        'winner' => $isWinner,
    ];
    $layout = $session->pizza_layout ?? [];
@endphp

<x-game-layout title="Baking your pizza" body-class="page-bake overflow-hidden" :idle="false">
    <section data-oven='@json($options)' class="oven-scene relative min-h-0 flex-1 overflow-hidden" aria-live="polite">

        <div class="oven-kitchen absolute inset-0" aria-hidden="true"></div>
        <div data-heat class="oven-heat absolute inset-0 opacity-40" aria-hidden="true"></div>

        <div data-camera class="oven-camera absolute inset-0 will-change-transform">
            <div class="oven-stage" data-stage>
                {{-- counter the oven stands on (extends past the stage edges) --}}
                <div class="oven-counter" aria-hidden="true"></div>

                {{-- BACK: chimney, dome body, chamber with fire --}}
                <svg class="oven-layer z-10" viewBox="0 0 1000 1100" aria-hidden="true">
                    <defs>
                        <radialGradient id="ov-chamber" cx="50%" cy="85%" r="75%">
                            <stop offset="0" stop-color="#FFB347"/>
                            <stop offset=".35" stop-color="#E8641E"/>
                            <stop offset=".75" stop-color="#5A1A08"/>
                            <stop offset="1" stop-color="#1A0703"/>
                        </radialGradient>
                    </defs>
                    {{-- chimney --}}
                    <rect x="440" y="40" width="120" height="160" rx="6" fill="#3B2416"/>
                    <rect x="428" y="28" width="144" height="26" rx="5" fill="#2A190F"/>
                    {{-- chamber (seen through the mouth) --}}
                    <path d="M300 690 V560 A200 130 0 0 1 700 560 V690 Z" fill="url(#ov-chamber)"/>
                    <ellipse cx="500" cy="690" rx="200" ry="14" fill="#2B0E05" opacity=".7"/>
                </svg>

                {{-- animated parts live in small separate layers so flickering
                     flames never repaint the big brick SVGs --}}
                <svg class="oven-fx z-10" viewBox="300 520 400 180" style="left:30%;top:47.2727%;width:40%;height:16.3636%" aria-hidden="true">
                    <defs>
                        <linearGradient id="ov-flame" x1="0" y1="1" x2="0" y2="0">
                            <stop offset="0" stop-color="#FFF3B0"/>
                            <stop offset=".35" stop-color="#FFB000"/>
                            <stop offset=".75" stop-color="#FF5A1F"/>
                            <stop offset="1" stop-color="#E31837" stop-opacity="0"/>
                        </linearGradient>
                    </defs>
                    <g data-fire-back>
                        <path class="oven-flame" d="M330 690 C320 640 350 610 345 570 C370 600 395 630 380 690 Z" fill="url(#ov-flame)"/>
                        <path class="oven-flame [animation-delay:-.2s]" d="M360 690 C352 630 385 590 392 540 C420 590 440 640 420 690 Z" fill="url(#ov-flame)"/>
                        <path class="oven-flame [animation-delay:-.35s]" d="M620 690 C600 640 625 600 630 560 C655 600 680 640 668 690 Z" fill="url(#ov-flame)"/>
                        <path class="oven-flame [animation-delay:-.1s]" d="M580 690 C572 640 598 600 606 552 C630 600 648 650 636 690 Z" fill="url(#ov-flame)"/>
                        {{-- logs --}}
                        <rect x="320" y="676" width="110" height="18" rx="9" fill="#3A1F10" transform="rotate(-8 375 685)"/>
                        <rect x="575" y="676" width="110" height="18" rx="9" fill="#3A1F10" transform="rotate(8 630 685)"/>
                    </g>
                </svg>

                {{-- PIZZA on the wooden peel --}}
                <div data-peel class="oven-peel">
                    <div data-peel-handle class="oven-peel-handle" aria-hidden="true"></div>
                    <div class="oven-peel-board" aria-hidden="true"></div>
                    <div data-pizza-raw class="absolute inset-0">
                        <x-pizza-render :pizza="$pizza" :layout="$layout" class="h-full w-full" />
                    </div>
                    <div data-pizza-baked class="absolute inset-0 opacity-0">
                        <x-pizza-render :pizza="$pizza" :layout="$layout" baked class="h-full w-full" />
                    </div>
                    <svg data-steam class="oven-steam" viewBox="0 0 200 160" aria-hidden="true">
                        <path d="M60 150 C40 120 80 100 60 70 C45 50 70 30 60 10"/>
                        <path d="M100 150 C80 115 120 95 100 60 C85 40 110 20 100 0" class="[animation-delay:-.9s]"/>
                        <path d="M140 150 C120 120 160 100 140 70 C125 50 150 30 140 10" class="[animation-delay:-1.7s]"/>
                    </svg>
                </div>

                {{-- FRONT: brick dome with the mouth cut out --}}
                <svg class="oven-layer z-20" viewBox="0 0 1000 1100" aria-hidden="true">
                    <defs>
                        <pattern id="ov-bricks" width="80" height="40" patternUnits="userSpaceOnUse">
                            <rect width="80" height="40" fill="#8E3B22"/>
                            <rect x="2" y="2" width="76" height="16" rx="2" fill="#A9472A"/>
                            <rect x="-38" y="22" width="76" height="16" rx="2" fill="#9A4026"/>
                            <rect x="42" y="22" width="76" height="16" rx="2" fill="#B04E2E"/>
                        </pattern>
                        <radialGradient id="ov-dome-shade" cx="38%" cy="30%" r="80%">
                            <stop offset="0" stop-color="#fff" stop-opacity=".18"/>
                            <stop offset=".55" stop-color="#000" stop-opacity="0"/>
                            <stop offset="1" stop-color="#000" stop-opacity=".55"/>
                        </radialGradient>
                    </defs>
                    @php
                        $dome = 'M140 830 V520 C140 260 300 150 500 150 C700 150 860 260 860 520 V830 Z';
                        $mouth = 'M300 690 V560 A200 130 0 0 1 700 560 V690 Z';
                    @endphp
                    <path d="{{ $dome }} {{ $mouth }}" fill="url(#ov-bricks)" fill-rule="evenodd"/>
                    <path d="{{ $dome }} {{ $mouth }}" fill="url(#ov-dome-shade)" fill-rule="evenodd"/>
                    {{-- arch of voussoir bricks --}}
                    <path d="M280 690 V560 A220 150 0 0 1 720 560 V690" fill="none" stroke="#C4643C" stroke-width="34" stroke-dasharray="30 5"/>
                    <path d="M280 690 V560 A220 150 0 0 1 720 560 V690" fill="none" stroke="#000" stroke-opacity=".25" stroke-width="2" transform="translate(0 18)"/>
                    {{-- plaque for the brand badge --}}
                    <rect x="380" y="292" width="240" height="96" rx="18" fill="#1A1A1A" stroke="#F6B425" stroke-width="5"/>
                    {{-- stone plinth with a fire slot --}}
                    <rect x="110" y="800" width="780" height="70" rx="10" fill="#4A4038"/>
                    <rect x="110" y="800" width="780" height="10" rx="5" fill="#6B5D51"/>
                    <rect x="360" y="822" width="280" height="30" rx="15" fill="#1A0A04"/>
                </svg>

                <svg class="oven-fx z-20" viewBox="240 420 520 300" style="left:24%;top:38.1818%;width:52%;height:27.2727%" aria-hidden="true">
                    <defs>
                        <radialGradient id="ov-lip-glow" cx="50%" cy="100%" r="70%">
                            <stop offset="0" stop-color="#FF8A2A" stop-opacity=".75"/>
                            <stop offset="1" stop-color="#FF8A2A" stop-opacity="0"/>
                        </radialGradient>
                    </defs>
                    {{-- warm light spilling over the bricks around the mouth --}}
                    <path data-lip-glow d="M240 720 V560 A260 190 0 0 1 760 560 V720 Z M300 690 V560 A200 130 0 0 1 700 560 V690 Z" fill="url(#ov-lip-glow)" fill-rule="evenodd" opacity=".7"/>
                </svg>
                <svg class="oven-fx z-20" viewBox="360 812 280 44" style="left:36%;top:73.8182%;width:28%;height:4%" aria-hidden="true">
                    <defs>
                        <linearGradient id="ov-flame-front" x1="0" y1="1" x2="0" y2="0">
                            <stop offset="0" stop-color="#9FD8FF"/>
                            <stop offset=".4" stop-color="#FFB000"/>
                            <stop offset="1" stop-color="#FF5A1F" stop-opacity=".1"/>
                        </linearGradient>
                    </defs>
                    <g data-fire-slot>
                        @foreach (range(0, 9) as $i)
                            <path class="oven-flame [animation-duration:.35s]" style="animation-delay: -{{ $i * 0.07 }}s"
                                  d="M{{ 372 + $i * 26 }} 852 C{{ 368 + $i * 26 }} 840 {{ 380 + $i * 26 }} 832 {{ 384 + $i * 26 }} 820 C{{ 392 + $i * 26 }} 834 {{ 398 + $i * 26 }} 842 {{ 394 + $i * 26 }} 852 Z"
                                  fill="url(#ov-flame-front)"/>
                        @endforeach
                    </g>
                </svg>

                {{-- Brand badge on the oven plaque (official logo file or labelled placeholder) --}}
                <div class="oven-plaque z-20">
                    <x-brand-logo variant="white" :height="34" />
                </div>

                {{-- Hinged iron door --}}
                <div data-door class="oven-door z-[25]" aria-hidden="true">
                    <div data-door-window class="oven-door-window"></div>
                    <span class="oven-door-handle"></span>
                </div>

                {{-- dims the kitchen for the final reveal (under the peel, z30) --}}
                <div data-dim class="oven-dim z-[28]" aria-hidden="true"></div>

                {{-- smoke from the chimney --}}
                <div class="oven-smoke z-10" aria-hidden="true">
                    <span></span><span class="[animation-delay:-1.3s]"></span><span class="[animation-delay:-2.6s]"></span>
                </div>
            </div>
        </div>


        <canvas data-embers class="pointer-events-none absolute inset-0 h-full w-full" aria-hidden="true"></canvas>

        {{-- UI --}}
        <div data-bake-panel class="glass-panel oven-panel">
            <div class="relative h-28 w-28 lg:h-40 lg:w-40">
                <svg viewBox="0 0 120 120" class="h-full w-full -rotate-90" aria-hidden="true">
                    <circle cx="60" cy="60" r="52" fill="none" stroke="rgb(255 255 255 / .12)" stroke-width="10"/>
                    <circle data-ring cx="60" cy="60" r="52" fill="none" stroke="url(#ring-grad)" stroke-width="10" stroke-linecap="round"
                            stroke-dasharray="326.73" stroke-dashoffset="326.73"/>
                    <defs>
                        <linearGradient id="ring-grad" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0" stop-color="#F6B425"/>
                            <stop offset="1" stop-color="#FF5A1F"/>
                        </linearGradient>
                    </defs>
                </svg>
                <div class="absolute inset-0 grid place-items-center text-center">
                    <span><span data-percent class="font-display text-4xl lg:text-5xl">0</span><span class="font-display text-xl lg:text-2xl">%</span></span>
                </div>
            </div>
            <div class="min-w-0">
                <p class="font-display text-3xl tracking-wider text-brand-gold lg:text-4xl">Baking…</p>
                <p data-status class="text-base font-semibold text-brand-white/85 lg:text-xl">Into the oven!</p>
            </div>
        </div>

        <p data-ding class="oven-ding" aria-hidden="true">DING!</p>

        <div data-ready class="pointer-events-none absolute inset-x-0 top-16 z-40 lg:top-[4%] flex flex-col items-center gap-3 px-4 text-center opacity-0">
            <h2 class="brush-banner text-3xl sm:text-5xl lg:text-6xl">Your {{ $pizza->name }} is ready!</h2>
        </div>

        @if ($isWinner)
            {{-- Winner reveal: score >= win_threshold (shown after the pizza lands) --}}
            <div data-win class="win-reveal pointer-events-none" role="status">
                <p data-win-title class="win-title">YOU WIN!</p>
                <div data-win-reward class="win-reward">
                    <x-pizza-slice data-win-slice class="w-16 shrink-0 lg:w-24" />
                    <div class="text-left">
                        <p class="text-xs font-bold uppercase tracking-[.25em] text-brand-black/60 lg:text-sm">Winner's reward</p>
                        <p class="font-display text-2xl leading-tight tracking-wide text-brand-red lg:text-4xl">+ {{ $winReward }}</p>
                        <p class="text-sm font-semibold text-brand-black/70 lg:text-base">Show your result to our staff to collect it!</p>
                    </div>
                </div>
            </div>
        @endif
        <p data-continue class="pointer-events-none absolute inset-x-0 bottom-[4%] z-40 text-center text-lg font-semibold text-brand-white/80 opacity-0 lg:text-2xl">
            Tap anywhere to see your score
        </p>

        @if ($canSkip)
            <button type="button" data-skip class="btn-ghost absolute right-4 top-4 z-50 min-h-0 py-2 text-sm">
                Skip <span aria-hidden="true">⏭</span>
            </button>
        @endif

        <noscript>
            <div class="absolute inset-0 z-50 grid place-items-center bg-brand-black/90">
                <a href="{{ route('result', $session) }}" class="btn-brand">See my score</a>
            </div>
        </noscript>
    </section>
</x-game-layout>
