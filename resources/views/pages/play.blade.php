{{--
    Game screen. All gameplay is client-side (resources/js/game/*); the
    server issues the start timestamp/config and validates the finish.
--}}
@php
    $gameOptions = [
        'startUrl' => route('api.game.start', $session),
        'finishUrl' => route('api.game.finish', $session),
        'homeUrl' => route('landing'),
        'preview' => $preview,
        'sounds' => $sounds,
    ];
    $recipe = $pizza->ingredients;
    $threshold = max(1, (int) setting('combo_threshold'));
@endphp

<x-game-layout title="Play" body-class="h-[100dvh] overflow-hidden" :idle="false">
    <section data-game='@json($gameOptions)'
             class="relative flex min-h-0 flex-1 gap-4 p-2 sm:p-4">

        {{-- ============ Stage ============ --}}
        <div data-shake class="relative min-h-0 flex-1">
            <div data-stage class="game-stage relative h-full w-full overflow-hidden rounded-3xl border border-brand-white/10 bg-brand-black/30">

                {{-- warm light shafts behind the action --}}
                <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_60%_45%_at_50%_100%,rgb(var(--brand-red)/.35),transparent_70%)]" aria-hidden="true"></div>

                {{-- Pizza on its wooden board --}}
                <div class="pointer-events-none absolute bottom-[3%] left-1/2 w-[min(46vw,40vh)] -translate-x-1/2 lg:w-[min(34vw,46vh)]">
                    <div class="absolute inset-[-8%] rounded-full bg-[radial-gradient(circle_at_40%_35%,#a8713f,#6b4220_70%,#4a2c14)] shadow-[0_30px_60px_rgb(0_0_0/.6)]" aria-hidden="true"></div>
                    <div data-pizza class="relative aspect-square">
                        {{-- Empty pizza: official photo or realistic drawn base (game_base_url()).
                             An <img>, so its SVG filters are rasterised once, not every shake frame. --}}
                        <img src="{{ game_base_url() }}" alt="" draggable="false" class="absolute inset-0 h-full w-full rounded-full object-cover">
                        <div data-pizza-toppings class="absolute inset-0"></div>
                    </div>
                </div>

                {{-- Falling items, particles, floating text, flash --}}
                <div data-layer="items" class="absolute inset-0 z-10"></div>
                <canvas data-layer="fx" class="pointer-events-none absolute inset-0 z-20"></canvas>
                <div data-layer="float" class="pointer-events-none absolute inset-0 z-30"></div>
                <div data-flash class="game-flash invisible" aria-hidden="true"></div>

                {{-- HUD (left) — pointer-events none so taps reach items underneath --}}
                <div class="pointer-events-none absolute left-2 top-2 z-30 flex flex-col items-start gap-3 sm:left-4 sm:top-4">
                    <div data-hud="time-badge" class="time-badge brush-badge h-24 w-36 sm:h-32 sm:w-48" role="timer" aria-live="off">
                        <span class="text-lg tracking-widest sm:text-2xl">TIME</span>
                        <span data-hud="time" class="-mt-1 text-5xl sm:text-7xl">{{ $preview['duration'] }}</span>
                    </div>

                    <div class="glass-panel rounded-2xl px-4 py-2 text-center">
                        <span class="block text-xs font-bold uppercase tracking-widest text-brand-white/60">Score</span>
                        <span data-hud="score" class="inline-block font-display text-4xl leading-none text-brand-gold sm:text-5xl">0</span>
                    </div>

                    <div data-hud="combo" class="combo-meter glass-panel rounded-2xl px-3 py-2">
                        <div data-hud="streak" class="flex gap-1.5">
                            @for ($i = 0; $i < $threshold; $i++)<span></span>@endfor
                        </div>
                        <div class="combo-active">
                            <span class="font-display text-2xl leading-none text-brand-gold">COMBO ×{{ setting('combo_multiplier') }}</span>
                            <span class="mt-1 block h-1.5 overflow-hidden rounded-full bg-brand-white/15"><span data-hud="combo-bar" class="block h-full origin-left bg-brand-gold"></span></span>
                        </div>
                    </div>
                </div>

                {{-- Mobile/tablet recipe strip (top right) --}}
                <ul class="pointer-events-none absolute right-2 top-2 z-30 flex max-w-[55%] flex-wrap justify-end gap-1.5 lg:hidden">
                    @foreach ($recipe as $ingredient)
                        <li data-counter="{{ $ingredient->id }}" class="recipe-chip">
                            <img src="{{ $ingredient->icon_url }}" alt="{{ $ingredient->name }}" class="h-8 w-8">
                            <span data-count class="text-xs font-bold">0/{{ $ingredient->pivot->required_count }}</span>
                        </li>
                    @endforeach
                </ul>

                {{-- Overlays --}}
                <div data-overlay class="absolute inset-0 z-40 grid place-items-center bg-brand-black/70 backdrop-blur-sm">
                    <div data-panel="ready" class="flex flex-col items-center gap-4 text-center">
                        <div class="ph-spinner"></div>
                        <p class="font-display text-5xl tracking-wide">Get ready…</p>
                    </div>

                    <div data-panel="paused" hidden class="flex flex-col items-center gap-4 text-center">
                        <p class="font-display text-7xl tracking-wide">Paused</p>
                        <p class="text-xl text-brand-white/80">Tap anywhere to continue</p>
                    </div>

                    <div data-panel="timeup" hidden class="flex flex-col items-center gap-3 text-center">
                        <span class="brush-banner text-5xl sm:text-7xl">Time's up!</span>
                        <p class="mt-2 text-xl uppercase tracking-widest text-brand-white/70">Your score</p>
                        <p data-bind="score" class="font-display text-8xl leading-none text-brand-gold sm:text-9xl">0</p>
                        <p data-if="bonus" hidden class="rounded-full bg-brand-gold px-4 py-1 font-bold text-brand-black">
                            Full recipe bonus +<span data-bind="bonus"></span> 🎉
                        </p>
                        <p class="mt-3 flex items-center gap-3 text-brand-white/70"><span class="ph-spinner !h-6 !w-6 !border-4"></span> Printing your order receipt…</p>
                    </div>

                    <div data-panel="error" hidden class="glass-panel flex max-w-md flex-col items-center gap-4 p-8 text-center">
                        <p class="font-display text-5xl text-brand-red">Oops!</p>
                        <p data-bind="message" class="text-lg"></p>
                        <a href="{{ route('landing') }}" class="btn-brand text-2xl">Back to start</a>
                    </div>
                </div>
            </div>
        </div>

        {{-- ============ Right glass panel (kiosk / desktop) ============ --}}
        <aside class="glass-panel hidden w-[400px] shrink-0 flex-col gap-4 overflow-hidden p-5 lg:flex xl:w-[440px]">
            <div class="-mx-5 -mt-5 bg-brand-red px-5 py-2 font-display text-2xl tracking-wider">Choose your pizza variety</div>
            <div class="flex items-center gap-4 rounded-2xl bg-brand-black/40 p-3">
                @if ($pizza->image_url)
                    <img src="{{ $pizza->image_url }}" alt="" class="h-24 w-24 rounded-full object-cover">
                @else
                    <x-pizza-render :pizza="$pizza" class="h-24 w-24 shrink-0" />
                @endif
                <span class="font-display text-3xl leading-none tracking-wide">{{ $pizza->name }}</span>
            </div>

            <div class="-mx-5 bg-brand-red px-5 py-2 font-display text-2xl tracking-wider">Select the right ingredients</div>
            <ul class="grid grid-cols-2 gap-3 xl:grid-cols-3">
                @foreach ($recipe as $ingredient)
                    <li data-counter="{{ $ingredient->id }}" class="recipe-card">
                        <span class="recipe-check" aria-hidden="true">✓</span>
                        <img src="{{ $ingredient->icon_url }}" alt="" class="h-14 w-14 drop-shadow-[0_4px_4px_rgb(0_0_0/.5)]">
                        <span class="text-sm font-semibold">{{ $ingredient->name }}</span>
                        <span data-count class="font-display text-2xl leading-none">0/{{ $ingredient->pivot->required_count }}</span>
                        <span class="h-1.5 w-full overflow-hidden rounded-full bg-brand-white/10"><span data-progress class="block h-full origin-left scale-x-0 bg-[#5BE36B] transition-transform"></span></span>
                    </li>
                @endforeach
            </ul>

            <p class="mt-auto text-center text-sm text-brand-white/60">
                Tap the <span class="font-bold text-[#5BE36B]">right</span> toppings ·
                avoid the <span class="font-bold text-brand-red">wrong</span> ones!
            </p>
        </aside>
    </section>
</x-game-layout>
