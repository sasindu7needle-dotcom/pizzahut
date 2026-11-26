{{-- Public result (QR target, opened on the player's phone). First name only — no mobile, no email. --}}
<x-game-layout :title="$session->player->display_name.'\'s pizza'" :idle="false">
    <section class="mx-auto flex w-full max-w-xl flex-1 flex-col items-center justify-center gap-5 px-4 py-8 text-center">
        <span class="brush-banner text-2xl sm:text-3xl" data-animate>{{ $session->player->display_name }}'s {{ $session->pizza->name }}</span>

        <div class="relative mt-6" data-animate>
            <x-pizza-render :pizza="$session->pizza" :layout="$session->pizza_layout ?? []"
                            :baked="$session->status === 'baked'" class="w-[min(80vw,44vh)] drop-shadow-[0_20px_30px_rgb(0_0_0/.55)]" />
            <x-star-rating :stars="$stars" class="absolute -top-8 left-1/2 -translate-x-1/2 text-6xl" />
        </div>

        <p class="leading-none" data-animate>
            <span class="block font-display text-8xl">{{ $session->score }}</span>
            <span class="font-display text-2xl tracking-[.3em] text-brand-gold">points</span>
        </p>

        <p class="text-brand-white/70" data-animate>
            Played {{ $session->finished_at?->timezone(config('game.display_timezone'))->format('d M Y') }}
            &middot; {{ rtrim(rtrim(number_format((float) $session->accuracy, 1), '0'), '.') }}% accuracy
            &middot; best combo &times;{{ $session->best_combo }}
        </p>

        <div class="flex flex-wrap justify-center gap-3" data-animate>
            @if ($orderNowUrl)
                <a href="{{ $orderNowUrl }}" target="_blank" rel="noopener" class="btn-brand">Order now</a>
            @endif
            <a href="{{ route('leaderboard') }}" class="btn-ghost">See the leaderboard</a>
        </div>

        <p class="text-sm text-brand-white/50" data-animate>Play the {{ config('brand.campaign_title') }} at the Pizza Hut booth!</p>
    </section>
</x-game-layout>
