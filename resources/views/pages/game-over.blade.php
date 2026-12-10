{{--
    Game over (score below the win cut-off): the flow ends here — no receipt,
    oven or result screen. Score count-up comes from pages/result.js.
--}}
<x-game-layout title="Nice try" body-class="page-result">
    <section data-result data-celebrate="0"
             class="mx-auto flex w-full max-w-3xl flex-1 flex-col items-center justify-center gap-6 px-4 py-8 text-center">

        <span class="brush-banner text-3xl lg:text-4xl" data-animate>
            Nice try, {{ $session->player->display_name }}!
        </span>

        <x-pizza-render :pizza="$session->pizza" :layout="$session->pizza_layout ?? []"
                        class="w-[min(56vw,26vh)] drop-shadow-[0_20px_30px_rgb(0_0_0/.55)] lg:w-[min(24vw,28vh)]"
                        data-animate />

        <p class="leading-none" data-animate>
            <span class="block font-display text-[5.5rem] leading-none tracking-wide text-brand-white drop-shadow-[0_6px_0_rgb(var(--brand-red))] lg:text-[8.5rem]"
                  data-score="{{ $session->score }}">{{ $session->score }}</span>
            <span class="font-display text-3xl tracking-[.3em] text-brand-gold">points</span>
        </p>

        <p class="text-base font-semibold text-brand-white/75 lg:text-lg" data-animate>
            Score <span class="text-brand-gold">{{ $winThreshold }}+</span> to win.
        </p>

        <div class="mt-2 flex flex-wrap items-center justify-center gap-3" data-animate>
            @if ($canReplay)
                <form method="POST" action="{{ route('play-again', $session) }}" data-transition>
                    @csrf
                    <button type="submit" class="btn-brand">Play again</button>
                </form>
            @endif
            <a href="{{ route('kiosk.reset') }}" class="{{ $canReplay ? 'btn-ghost text-lg' : 'btn-brand' }}">New player</a>
        </div>
    </section>
</x-game-layout>
