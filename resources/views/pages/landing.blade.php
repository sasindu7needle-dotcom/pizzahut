{{--
    Landing — animated hero (spinning pizza + orbiting toppings), How to Play,
    scoring key and START.
--}}
<x-game-layout :idle="false">
    @php $keyVisual = brand_asset('key_visual'); @endphp

    @if ($keyVisual)
        {{-- Official campaign key visual as a soft full-bleed backdrop --}}
        <div class="pointer-events-none absolute inset-0 -z-0 opacity-25" aria-hidden="true"
             style="background: url('{{ $keyVisual }}') center/cover no-repeat; mask-image: linear-gradient(180deg, #000 30%, transparent);"></div>
    @endif

    <section class="relative mx-auto grid w-full max-w-[1700px] flex-1 items-center gap-6 px-4 pb-4 pt-6 sm:px-8 lg:grid-cols-[1.05fr_1fr] lg:gap-10">

        {{-- Left: title, copy, CTA, scoring key --}}
        <div class="order-2 flex flex-col items-center gap-5 text-center lg:order-1 lg:items-start lg:text-left">
            <span data-animate class="brush-banner text-lg sm:text-2xl">{{ $scoring['duration'] }}-second pizza challenge</span>

            <h2 data-animate class="font-display text-6xl leading-[0.9] tracking-wide sm:text-7xl xl:text-[7.5rem]">
                Catch the right
                <span class="block text-brand-red drop-shadow-[0_6px_0_rgb(0_0_0/.5)]">toppings!</span>
            </h2>

            <p data-animate class="max-w-xl text-lg text-brand-white/80 sm:text-xl">
                Pick your pizza, memorise its toppings, then tap the right ones as they fall.
                Bake it in our oven and top the leaderboard!
            </p>

            <a href="{{ route('register') }}" data-animate data-ripple
               class="btn-brand pulse-ring px-16 py-3 text-5xl sm:text-6xl">
                Start<span class="sr-only"> playing the {{ config('brand.campaign_title') }}</span>
                <svg class="h-10 w-10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </a>

            <a href="{{ route('leaderboard') }}" data-animate class="btn-ghost text-lg">
                <span aria-hidden="true">🏆</span> Leaderboard
            </a>

            {{-- Scoring key --}}
            <ul data-animate class="grid w-full max-w-2xl grid-cols-2 gap-3 sm:grid-cols-4" aria-label="Scoring">
                <li class="glass-panel flex flex-col items-center gap-1 rounded-2xl px-3 py-3">
                    <span class="font-display text-4xl text-[#5BE36B]">+{{ $scoring['correct'] }}</span>
                    <span class="text-xs font-semibold uppercase tracking-wider text-brand-white/70">Right topping</span>
                </li>
                <li class="glass-panel flex flex-col items-center gap-1 rounded-2xl px-3 py-3">
                    <span class="font-display text-4xl text-brand-red">−{{ $scoring['wrong'] }}</span>
                    <span class="text-xs font-semibold uppercase tracking-wider text-brand-white/70">Wrong item</span>
                </li>
                <li class="glass-panel flex flex-col items-center gap-1 rounded-2xl px-3 py-3">
                    <span class="font-display text-4xl text-brand-gold">×{{ $scoring['comboMultiplier'] }}</span>
                    <span class="text-xs font-semibold uppercase tracking-wider text-brand-white/70">{{ $scoring['comboThreshold'] }} in a row</span>
                </li>
                <li class="glass-panel flex flex-col items-center gap-1 rounded-2xl px-3 py-3">
                    <span class="font-display text-4xl text-brand-gold">+{{ $scoring['bonus'] }}</span>
                    <span class="text-xs font-semibold uppercase tracking-wider text-brand-white/70">Full recipe</span>
                </li>
            </ul>
        </div>

        {{-- Right: hero pizza with orbiting toppings --}}
        <div data-animate class="order-1 mx-auto w-[min(78vw,46vh)] lg:order-2 lg:w-[min(42vw,62vh)]">
            <div class="hero-stage relative aspect-square">
                {{-- glow --}}
                <div class="absolute inset-[8%] rounded-full bg-brand-red/40 blur-3xl" aria-hidden="true"></div>
                <div class="absolute inset-[14%] rounded-full bg-brand-gold/20 blur-2xl" aria-hidden="true"></div>

                {{-- wooden board --}}
                <div class="absolute inset-[12%] rounded-full bg-[radial-gradient(circle_at_40%_35%,#a8713f,#6b4220_70%,#4a2c14)] shadow-[0_30px_60px_rgb(0_0_0/.6)]" aria-hidden="true"></div>

                @if ($heroPizza?->image_url)
                    <img src="{{ $heroPizza->image_url }}" alt="{{ $heroPizza->name }}"
                         class="absolute inset-[15%] h-[70%] w-[70%] rounded-full object-cover will-change-transform animate-[spin_40s_linear_infinite]">
                @else
                    <x-pizza-render :pizza="$heroPizza" realistic class="absolute inset-[15%] h-[70%] w-[70%] will-change-transform animate-[spin_40s_linear_infinite]" />
                @endif

                @foreach ($orbiting as $i => $ingredient)
                    {{-- spin (rotate) > arm (static offset) > counter-spin > bob: every
                         animated layer only animates rotate/translate, so it stays on the compositor --}}
                    <div class="orbit-item" aria-hidden="true"
                         style="--delay: -{{ round(24 / max(count($orbiting), 1) * $i, 2) }}s; --dur: 24s;">
                        <div class="orbit-arm">
                            <div class="orbit-counter">
                                <img src="{{ $ingredient->icon_url }}" alt="" draggable="false">
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- How to play --}}
    <section class="mx-auto w-full max-w-[1700px] px-4 pb-6 sm:px-8" aria-labelledby="how-to-play">
        <h3 id="how-to-play" data-animate class="mb-3 text-center font-display text-3xl tracking-wider text-brand-gold lg:text-left">How to play</h3>
        <ol class="grid gap-3 sm:grid-cols-3">
            @foreach ([
                ['Choose', 'Pick your favourite pizza variety.', '🍕'],
                ['Memorise', 'Study the right toppings for a few seconds.', '👀'],
                ['Top it!', 'Tap the right toppings as they fall — avoid the wrong ones!', '👆'],
            ] as $n => [$title, $copy, $emoji])
                <li data-animate class="glass-panel flex items-center gap-4 rounded-2xl p-4">
                    <span class="brush-badge h-14 w-16 shrink-0 text-3xl">{{ $n + 1 }}</span>
                    <div>
                        <p class="font-display text-2xl tracking-wide">{{ $title }} <span aria-hidden="true">{{ $emoji }}</span></p>
                        <p class="text-sm text-brand-white/70">{{ $copy }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    </section>
</x-game-layout>
