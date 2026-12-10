{{--
    Result: score count-up, stars, rank, top-10 leaderboard (masked mobiles),
    voucher, QR to the public result page, play again / new player.
--}}
@php
    $onBoard = $board->firstWhere('player_id', $session->player_id);
    $periodLabel = $period === 'today' ? 'today' : 'all-time';
    $voucherShown = in_array($voucherStatus, ['new', 'existing', 'already_rewarded'], true);
@endphp

<x-game-layout title="Your score" body-class="page-result">
    <section data-result
             data-celebrate="{{ $isWinner || ($rank && $rank <= 3) || $voucherStatus === 'new' ? '1' : '0' }}"
             class="mx-auto grid w-full max-w-[1700px] flex-1 grid-cols-1 items-center gap-6 px-4 py-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] lg:gap-10 lg:px-10 lg:py-4">

        {{-- ===================== Score ===================== --}}
        <div class="flex flex-col items-center gap-4 text-center">
            <span class="brush-banner text-2xl lg:text-3xl" data-animate>
                {{ $isWinner ? 'You win' : 'Great job' }}, {{ $session->player->display_name }}!
            </span>

            <div class="relative mt-14 lg:mt-12" data-animate>
                <x-pizza-render :pizza="$session->pizza" :layout="$session->pizza_layout ?? []"
                                :baked="$session->status === 'baked'"
                                class="w-[min(56vw,26vh)] drop-shadow-[0_20px_30px_rgb(0_0_0/.55)] lg:w-[min(24vw,28vh)]" />
                <x-star-rating :stars="$stars" class="absolute -top-8 left-1/2 -translate-x-1/2 text-6xl lg:-top-10 lg:text-7xl" />
            </div>

            <p class="leading-none" data-animate>
                <span class="block font-display text-[5.5rem] leading-none tracking-wide text-brand-white drop-shadow-[0_6px_0_rgb(var(--brand-red))] lg:text-[8.5rem]"
                      data-score="{{ $session->score }}">{{ $session->score }}</span>
                <span class="font-display text-3xl tracking-[.3em] text-brand-gold">points</span>
            </p>

            @if ($rank)
                <p class="rank-pill" data-animate>
                    <span class="font-display text-4xl text-brand-gold">#{{ $rank }}</span>
                    <span>{{ $periodLabel }} out of {{ $players }} {{ \Illuminate\Support\Str::plural('player', $players) }}</span>
                </p>
            @endif

            <dl class="flex flex-wrap justify-center gap-2" data-animate>
                <div class="stat-chip"><dt>Accuracy</dt><dd>{{ rtrim(rtrim(number_format((float) $session->accuracy, 1), '0'), '.') }}%</dd></div>
                <div class="stat-chip"><dt>Correct</dt><dd>{{ $session->correct_count }}</dd></div>
                <div class="stat-chip"><dt>Best combo</dt><dd>&times;{{ $session->best_combo }}</dd></div>
                @if ($session->bonus_awarded)
                    <div class="stat-chip !border-brand-gold/60"><dt>Recipe bonus</dt><dd>✓</dd></div>
                @endif
            </dl>

            @if ($isWinner)
                <div class="win-reward" data-animate data-win-card>
                    <x-pizza-slice class="w-14 shrink-0 lg:w-20" />
                    <div class="text-left">
                        <p class="text-xs font-bold uppercase tracking-[.25em] text-brand-black/60">Winner! You scored {{ $winThreshold }}+</p>
                        <p class="font-display text-2xl leading-tight tracking-wide text-brand-red lg:text-3xl">+ {{ $winReward }}</p>
                        <p class="text-sm font-semibold text-brand-black/70">Show this screen to our staff to collect it.</p>
                    </div>
                </div>
            @elseif ($winEnabled)
                <p class="text-base font-semibold text-brand-white/75 lg:text-lg" data-animate>
                    Score <span class="text-brand-gold">{{ $winThreshold }}+</span> to win {{ $winReward }}!
                    Only {{ max(0, $winThreshold - $session->score) }} more points next time.
                </p>
            @endif

            <div class="mt-2 flex flex-wrap items-center justify-center gap-3" data-animate>
                @if ($canReplay)
                    <form method="POST" action="{{ route('play-again', $session) }}" data-transition>
                        @csrf
                        <button type="submit" class="btn-brand">Play again</button>
                    </form>
                @endif
                <a href="{{ route('kiosk.reset') }}" class="{{ $canReplay ? 'btn-ghost text-lg' : 'btn-brand' }}">New player</a>
                @if ($orderNowUrl)
                    <a href="{{ $orderNowUrl }}" target="_blank" rel="noopener" class="btn-ghost border-brand-gold/60 text-lg text-brand-gold">
                        Order now <span aria-hidden="true">→</span>
                    </a>
                @endif
            </div>
        </div>

        {{-- ===================== Leaderboard + rewards ===================== --}}
        <div class="flex min-w-0 flex-col gap-4">
            <div class="glass-panel rounded-3xl p-4 lg:p-6" data-animate>
                <div class="mb-3 flex items-baseline justify-between gap-3">
                    <h2 class="font-display text-3xl tracking-wider lg:text-4xl">
                        {{ $period === 'today' ? "Today's" : 'All-time' }} <span class="text-brand-red">top {{ $board->count() ?: '' }}</span>
                    </h2>
                    <a href="{{ route('leaderboard') }}" class="text-sm font-semibold text-brand-white/60 underline-offset-4 hover:underline">Full leaderboard</a>
                </div>

                <ol class="flex flex-col gap-1.5">
                    @foreach ($board as $row)
                        <li @class(['board-row', 'is-me' => $row->player_id === $session->player_id])>
                            <span class="board-pos pos-{{ $row->position }}">{{ $row->position }}</span>
                            <span class="min-w-0 flex-1 truncate font-semibold">{{ $row->player->display_name }}</span>
                            <span class="hidden font-mono text-sm text-brand-white/50 sm:inline">{{ $row->player->masked_mobile }}</span>
                            <span class="w-16 text-right font-display text-2xl tabular-nums">{{ $row->score }}</span>
                        </li>
                    @endforeach
                    @if (! $onBoard && $rank)
                        <li class="board-row is-me">
                            <span class="board-pos">{{ $rank }}</span>
                            <span class="min-w-0 flex-1 truncate font-semibold">{{ $session->player->display_name }}</span>
                            <span class="hidden font-mono text-sm text-brand-white/50 sm:inline">{{ $session->player->masked_mobile }}</span>
                            <span class="w-16 text-right font-display text-2xl tabular-nums">{{ $session->score }}</span>
                        </li>
                    @endif
                </ol>
            </div>

            @if ($vouchersEnabled || $qr)
                <div class="grid gap-4 {{ $vouchersEnabled && $qr ? 'sm:grid-cols-[1fr_auto]' : '' }}" data-animate>
                    @if ($vouchersEnabled)
                        @if ($voucherShown)
                            <div class="voucher-card" data-voucher>
                                <p class="text-sm font-bold uppercase tracking-[.25em] text-brand-black/60">
                                    {{ $voucherStatus === 'already_rewarded' ? 'Your voucher' : 'You won a voucher!' }}
                                </p>
                                <p class="font-mono text-3xl font-black tracking-widest text-brand-red lg:text-4xl">{{ $voucher->code }}</p>
                                <p class="text-sm text-brand-black/70">
                                    @if ($voucherStatus === 'already_rewarded')
                                        One voucher per player — here's the one you already won.
                                    @else
                                        Show this code at the counter. Take a photo!
                                    @endif
                                </p>
                            </div>
                        @elseif ($voucherStatus === 'sold_out')
                            <div class="glass-panel rounded-3xl p-5 text-center">
                                <p class="font-display text-2xl tracking-wider text-brand-gold">You scored a reward!</p>
                                <p class="text-brand-white/80">Please ask our staff — vouchers are being restocked.</p>
                            </div>
                        @else
                            <div class="glass-panel rounded-3xl p-5 text-center">
                                <p class="font-display text-2xl tracking-wider">Score <span class="text-brand-gold">{{ $voucherThreshold }}+</span> to win a voucher!</p>
                                <p class="text-brand-white/70">Only {{ max(0, $voucherThreshold - $session->score) }} more points next time.</p>
                            </div>
                        @endif
                    @endif

                    @if ($qr)
                        <div class="glass-panel flex items-center gap-4 rounded-3xl p-4 {{ $vouchersEnabled ? '' : 'justify-center' }}">
                            <div class="qr-box">{!! $qr !!}</div>
                            <p class="max-w-[9rem] text-sm font-semibold leading-snug text-brand-white/80">Scan to save &amp; share your result</p>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </section>
</x-game-layout>
