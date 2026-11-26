{{-- Study the correct toppings, then 3-2-1-GO! into the game. --}}
<x-game-layout title="Get ready" :idle="false">
    <section class="mx-auto grid w-full max-w-[1600px] flex-1 items-center gap-6 px-4 py-6 sm:px-8 lg:grid-cols-[1fr_1.15fr] lg:gap-12"
             x-data="prepareScreen({{ Js::from(['studySeconds' => $studySeconds, 'playUrl' => route('play', $session)]) }})">

        {{-- Pizza --}}
        <div class="flex flex-col items-center gap-2 lg:gap-4" data-animate>
            <span class="brush-banner text-lg sm:text-2xl">Step 3 of 3 · Your pizza</span>
            <h2 class="text-center font-display text-4xl leading-none tracking-wide sm:text-7xl">{{ $pizza->name }}</h2>

            {{-- Small on phones so the recipe stays on screen during study time --}}
            <div class="relative w-[min(40vw,20vh)] lg:w-[min(70vw,44vh)]">
                <div class="absolute inset-[-6%] rounded-full bg-brand-red/30 blur-3xl" aria-hidden="true"></div>
                @if ($pizza->image_url)
                    <img src="{{ $pizza->image_url }}" alt="{{ $pizza->name }}" class="relative aspect-square w-full rounded-full object-cover drop-shadow-[0_25px_30px_rgb(0_0_0/.6)]">
                @else
                    <x-pizza-render :pizza="$pizza" class="relative w-full animate-[spin_50s_linear_infinite] drop-shadow-[0_25px_30px_rgb(0_0_0/.6)]" />
                @endif
            </div>
        </div>

        {{-- Recipe card --}}
        <div class="glass-panel flex flex-col gap-5 p-5 sm:p-8" data-animate>
            <div>
                <div class="mb-2 flex items-end justify-between gap-4">
                    <h3 class="font-display text-3xl tracking-wide text-brand-gold sm:text-4xl">Memorise these toppings!</h3>
                    <span class="font-display text-5xl leading-none" aria-live="polite">
                        <span x-text="remaining">{{ $studySeconds }}</span><span class="text-2xl text-brand-white/60">s</span>
                    </span>
                </div>
                <div class="h-3 overflow-hidden rounded-full bg-brand-white/10" role="progressbar" aria-label="Study time left"
                     :aria-valuenow="Math.round(progress)" aria-valuemin="0" aria-valuemax="100">
                    <div class="h-full rounded-full bg-gradient-to-r from-brand-gold to-brand-red" :style="`width: ${progress}%`"></div>
                </div>
            </div>

            <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach ($pizza->ingredients as $i => $ingredient)
                    <li class="relative flex flex-col items-center gap-1 rounded-2xl border-2 border-[#5BE36B]/40 bg-[#5BE36B]/10 p-3 text-center"
                        x-init="!PH.reducedMotion && gsap.from($el, { scale: 0.4, autoAlpha: 0, delay: 0.6 + {{ $i }} * 0.12, duration: 0.5, ease: 'back.out(2)' })">
                        <img src="{{ $ingredient->icon_url }}" alt="" class="h-16 w-16 drop-shadow-[0_6px_6px_rgb(0_0_0/.45)] sm:h-20 sm:w-20">
                        <span class="font-semibold">{{ $ingredient->name }}</span>
                        <span class="absolute right-2 top-2 rounded-full bg-[#5BE36B] px-2 text-sm font-black text-brand-black">
                            ×{{ $ingredient->pivot->required_count }}
                        </span>
                    </li>
                @endforeach
            </ul>

            <div>
                <h4 class="mb-3 font-display text-2xl tracking-wide text-brand-red">Avoid these!</h4>
                <ul class="flex flex-wrap gap-4">
                    @foreach ($avoid as $item)
                        <li class="relative grid h-20 w-20 place-items-center rounded-2xl border-2 border-brand-red/50 bg-brand-red/10" title="{{ $item->name }}">
                            <img src="{{ $item->icon_url }}" alt="{{ $item->name }}" class="h-14 w-14">
                            <span class="absolute -right-2 -top-2 grid h-7 w-7 place-items-center rounded-full bg-brand-red text-sm font-black text-brand-white shadow" aria-hidden="true">✕</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <button type="button" @click="ready()" data-ripple class="btn-brand self-center text-3xl" :disabled="phase !== 'study'">
                I'm ready!
            </button>
        </div>

        {{-- 3-2-1-GO! overlay --}}
        <div x-ref="overlay" class="invisible fixed inset-0 z-50 grid place-items-center bg-brand-black/80 opacity-0 backdrop-blur-sm" aria-live="assertive">
            <span x-ref="count" x-text="countText" class="brush-badge h-[38vmin] w-[46vmin] text-[22vmin]"></span>
        </div>
    </section>
</x-game-layout>
