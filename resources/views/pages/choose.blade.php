{{-- Choose a pizza variety — swipeable carousel of 3D-tilt cards. --}}
<x-game-layout title="Choose your pizza">
    <section class="flex w-full flex-1 flex-col justify-center py-6"
             x-data="pizzaCarousel({ selected: {{ Js::from(old('pizza_id') ? (int) old('pizza_id') : null) }} })">

        <div class="mb-4 px-4 text-center" data-animate>
            <span class="brush-banner text-lg sm:text-2xl">Step 2 of 3</span>
            <h2 class="mt-3 font-display text-4xl tracking-wide sm:text-6xl">
                Hi {{ $session->player->display_name }}!
                <span class="text-brand-red">Choose your pizza variety</span>
            </h2>
        </div>

        <form method="POST" action="{{ route('choose.store') }}" data-transition class="flex flex-col items-center gap-5">
            @csrf

            <div class="relative w-full" data-animate>
                {{-- Arrows (kiosk) --}}
                <button type="button" @click="prev()" :disabled="active === 0" aria-label="Previous pizza"
                        class="absolute left-2 top-1/2 z-10 hidden h-16 w-16 -translate-y-1/2 place-items-center rounded-full bg-brand-black/70 text-3xl shadow-glass backdrop-blur transition hover:scale-110 active:scale-95 disabled:opacity-30 sm:grid lg:left-8">‹</button>
                <button type="button" @click="next()" :disabled="active === count - 1" aria-label="Next pizza"
                        class="absolute right-2 top-1/2 z-10 hidden h-16 w-16 -translate-y-1/2 place-items-center rounded-full bg-brand-black/70 text-3xl shadow-glass backdrop-blur transition hover:scale-110 active:scale-95 disabled:opacity-30 sm:grid lg:right-8">›</button>

                <div x-ref="track"
                     class="no-scrollbar flex snap-x snap-mandatory gap-6 overflow-x-auto px-[max(1rem,calc(50%-min(42vw,210px)))] pb-8 pt-16 lg:gap-10"
                     role="radiogroup" aria-label="Pizza varieties">
                    @foreach ($pizzas as $i => $pizza)
                        <label data-card data-index="{{ $i }}" data-id="{{ $pizza->id }}" data-tilt
                               class="w-[min(84vw,420px)] shrink-0 snap-center cursor-pointer"
                               @click="pick({{ $pizza->id }}, {{ $i }})">
                            <input type="radio" name="pizza_id" value="{{ $pizza->id }}" class="sr-only"
                                   :checked="selected === {{ $pizza->id }}">

                            <div data-tilt-inner
                                 class="glass-panel relative flex h-full flex-col items-center gap-3 overflow-visible rounded-[2rem] p-6 text-center transition-[box-shadow,border-color] duration-300"
                                 :class="selected === {{ $pizza->id }} ? '!border-brand-gold shadow-glow-gold !bg-brand-red/20' : ''">
                                <span class="tilt-glare" aria-hidden="true"></span>

                                {{-- Selected badge --}}
                                <span x-show="selected === {{ $pizza->id }}" x-transition.scale.origin.center x-cloak
                                      class="absolute -right-3 -top-3 grid h-14 w-14 place-items-center rounded-full bg-brand-gold text-2xl font-black text-brand-black shadow-glow-gold">✓</span>

                                <div class="relative -mt-14 w-[78%] [transform:translateZ(60px)]">
                                    @if ($pizza->image_url)
                                        <img src="{{ $pizza->image_url }}" alt="{{ $pizza->name }}"
                                             class="aspect-square w-full rounded-full object-cover drop-shadow-[0_20px_25px_rgb(0_0_0/.6)]" draggable="false">
                                    @else
                                        <x-pizza-render :pizza="$pizza" class="w-full drop-shadow-[0_20px_25px_rgb(0_0_0/.6)]" />
                                    @endif
                                </div>

                                <h3 class="font-display text-4xl leading-none tracking-wide [transform:translateZ(40px)]">{{ $pizza->name }}</h3>
                                <p class="min-h-[3rem] text-sm text-brand-white/70">{{ $pizza->description }}</p>

                                <ul class="flex flex-wrap justify-center gap-2" aria-label="Toppings">
                                    @foreach ($pizza->ingredients as $ingredient)
                                        <li class="flex items-center gap-1 rounded-full bg-brand-black/50 py-1 pl-1 pr-3 text-xs font-semibold">
                                            <img src="{{ $ingredient->icon_url }}" alt="" class="h-7 w-7">
                                            {{ $ingredient->name }}
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- Dots --}}
            <div class="flex gap-2" aria-hidden="true">
                <template x-for="i in count" :key="i">
                    <button type="button" tabindex="-1" @click="go(i - 1)"
                            class="h-3 rounded-full transition-all"
                            :class="active === i - 1 ? 'w-10 bg-brand-red' : 'w-3 bg-brand-white/30'"></button>
                </template>
            </div>

            @error('pizza_id')
                <p class="ph-error" role="alert">⚠ {{ $message }}</p>
            @enderror

            <button type="submit" data-ripple class="btn-brand text-4xl" :disabled="selected === null"
                    :class="selected === null ? 'opacity-40 grayscale pointer-events-none' : 'pulse-ring'">
                Let's cook! 🔥
            </button>
        </form>
    </section>
</x-game-layout>
