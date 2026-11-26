{{--
    Order receipt: the raw pizza exactly as the player built it (left) and a
    printed Pizza Hut order receipt (right) that slides up from the bottom.
    All numbers come from the server-validated session.
--}}
@php
    $finished = $session->finished_at?->timezone(config('game.display_timezone'));
    $isBaked = $session->status === \App\Models\GameSession::STATUS_BAKED;

    // Decorative barcode derived from the order number.
    $bars = [];
    $x = 0;
    foreach (str_split(str_replace('-', '', $session->short_code)) as $char) {
        foreach (str_split(str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT)) as $i => $bit) {
            $w = $bit === '1' ? 3 : 1.5;
            if ($i % 2 === 0) {
                $bars[] = ['x' => $x, 'w' => $w];
            }
            $x += $w + 1.5;
        }
    }
@endphp

<x-game-layout title="Your order" body-class="page-receipt">
    <section data-receipt-page
             class="mx-auto grid w-full max-w-7xl flex-1 grid-cols-1 items-center gap-6 px-4 py-6 lg:grid-cols-[1fr_minmax(0,30rem)] lg:gap-12 lg:px-10 lg:py-4">

        {{-- The pizza, as built --}}
        <div class="flex flex-col items-center gap-5 lg:row-span-2">
            <span class="brush-banner text-2xl lg:text-3xl" data-animate>Your pizza, your way!</span>

            <div class="relative my-6 w-[min(72vw,40vh)] lg:my-10 lg:w-[min(36vw,48vh)]" data-animate>
                <div class="absolute inset-[-9%] rounded-full bg-[radial-gradient(circle_at_40%_35%,#a8713f,#6b4220_70%,#4a2c14)] shadow-[0_30px_60px_rgb(0_0_0/.6)]" aria-hidden="true"></div>
                <div class="relative" data-receipt-pizza>
                    <x-pizza-render :pizza="$pizza" :layout="$session->pizza_layout ?? []" class="w-full" />
                </div>
                <span class="absolute -right-2 top-2 rotate-12 rounded-full bg-brand-gold px-4 py-2 font-display text-xl tracking-wider text-brand-black shadow-lg lg:text-2xl">
                    Raw &amp; ready
                </span>
            </div>

            <p class="text-center text-brand-white/70" data-animate>
                {{ count($session->pizza_layout ?? []) }} toppings placed &middot; exactly where you dropped them
            </p>

            {{-- Desktop / kiosk call to action --}}
            <form method="POST" action="{{ route('bake.start', $session) }}" data-transition class="hidden lg:block" data-animate>
                @csrf
                <button type="submit" class="btn-brand btn-bake px-14 text-4xl">
                    {{ $isBaked ? 'Bake it again' : 'Bake my pizza' }} <span aria-hidden="true">🔥</span>
                </button>
            </form>
        </div>

        {{-- Printed receipt --}}
        <div class="receipt-wrap mx-auto w-full max-w-md lg:max-w-none" data-receipt>
            <article class="receipt-paper" aria-label="Order receipt {{ $session->short_code }}">
                <header class="flex flex-col items-center gap-1 text-center" data-line>
                    <x-brand-logo :height="36" />
                    <p class="font-display text-2xl tracking-widest text-brand-red">{{ config('brand.campaign_title') }}</p>
                    <p class="text-xs uppercase tracking-[.3em]">*** Order receipt ***</p>
                </header>

                <hr class="receipt-rule" data-line>

                <dl class="receipt-meta" data-line>
                    <dt>Order no.</dt><dd class="font-bold">{{ $session->short_code }}</dd>
                    <dt>Date</dt><dd>{{ $finished?->format('d M Y, h:i A') }}</dd>
                    <dt>Player</dt><dd class="truncate">{{ $session->player->name }}</dd>
                    <dt>Mobile</dt><dd>{{ $session->player->masked_mobile }}</dd>
                </dl>

                <hr class="receipt-rule" data-line>

                <p class="receipt-row font-bold uppercase" data-line>
                    <span>1 &times; {{ $pizza->name }}</span>
                </p>

                <p class="receipt-heading" data-line>Toppings collected</p>
                <ul class="space-y-0.5">
                    @foreach ($receipt['toppings'] as $row)
                        <li class="receipt-row" data-line>
                            <span class="flex min-w-0 items-center gap-2">
                                <img src="{{ $row['ingredient']->icon_url }}" alt="" class="h-5 w-5 shrink-0">
                                <span class="truncate">{{ $row['ingredient']->name }}</span>
                            </span>
                            <span class="receipt-dots" aria-hidden="true"></span>
                            <span class="shrink-0 tabular-nums">
                                {{ $row['count'] }}/{{ $row['required'] }}
                                <span class="{{ $row['done'] ? 'text-emerald-700' : 'text-black/30' }}" aria-label="{{ $row['done'] ? 'complete' : 'incomplete' }}">{{ $row['done'] ? '✓' : '·' }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>

                <p class="receipt-heading" data-line>Wrong items caught</p>
                @if ($receipt['wrong'])
                    <ul class="grid grid-cols-2 gap-x-4 gap-y-0.5 text-brand-red-dark" data-line>
                        @foreach ($receipt['wrong'] as $row)
                            <li class="receipt-row">
                                <img src="{{ $row['ingredient']->icon_url }}" alt="" class="h-5 w-5 shrink-0">
                                <span class="min-w-0 flex-1 truncate">{{ $row['ingredient']->name }}</span>
                                <span class="shrink-0 tabular-nums">&times;{{ $row['count'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="receipt-row italic text-black/60" data-line><span>None &mdash; clean kitchen!</span></p>
                @endif

                <hr class="receipt-rule" data-line>

                <dl class="receipt-stats" data-line>
                    <div><dt>Correct</dt><dd>{{ $session->correct_count }}</dd></div>
                    <div><dt>Wrong</dt><dd>{{ $session->wrong_count }}</dd></div>
                    <div><dt>Accuracy</dt><dd>{{ rtrim(rtrim(number_format((float) $session->accuracy, 1), '0'), '.') }}%</dd></div>
                    <div><dt>Best combo</dt><dd>&times;{{ $session->best_combo }}</dd></div>
                </dl>
                <p class="receipt-row text-sm" data-line>
                    <span>Full recipe bonus</span><span class="receipt-dots" aria-hidden="true"></span>
                    <span class="font-bold">{{ $session->bonus_awarded ? '+'.$receipt['bonus_points'] : 'not this time' }}</span>
                </p>

                <div class="receipt-total" data-line>
                    <span>Total score</span>
                    <span class="tabular-nums" data-count-to="{{ $session->score }}">{{ $session->score }}</span>
                </div>

                <svg class="mx-auto mt-2 h-10 w-full max-w-[15rem]" viewBox="0 0 {{ $x }} 40" preserveAspectRatio="none" aria-hidden="true" data-line>
                    @foreach ($bars as $bar)
                        <rect x="{{ $bar['x'] }}" y="0" width="{{ $bar['w'] }}" height="40" fill="#111"/>
                    @endforeach
                </svg>
                <p class="text-center text-xs tracking-[.4em]" data-line>{{ $session->short_code }}</p>

                <p class="mt-2 text-center font-bold uppercase" data-line>Thank you for playing with Pizza Hut!</p>
            </article>
        </div>

        {{-- Mobile call to action (after the receipt) --}}
        <form method="POST" action="{{ route('bake.start', $session) }}" data-transition class="flex justify-center pb-4 lg:hidden">
            @csrf
            <button type="submit" class="btn-brand btn-bake w-full max-w-md text-3xl">
                {{ $isBaked ? 'Bake it again' : 'Bake my pizza' }} <span aria-hidden="true">🔥</span>
            </button>
        </form>
    </section>
</x-game-layout>
