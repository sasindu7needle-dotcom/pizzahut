{{--
    Public leaderboard. Big-screen mode (?screen=1): bigger type, auto-refresh
    and alternating today / all-time. Masked mobiles + first names only.
--}}
@php
    $options = [
        'rows' => $rows,
        'period' => $period,
        'screen' => $screen,
        'refresh' => $refresh,
        'dataUrl' => route('leaderboard.data'),
    ];
@endphp

<x-game-layout title="Leaderboard" :idle="false" :body-class="$screen ? 'is-big-screen' : ''">
    <section x-data="leaderboardBoard(@js($options))"
             class="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-5 px-4 py-6 lg:py-8 {{ $screen ? 'max-w-6xl' : '' }}">

        <div class="flex flex-wrap items-center justify-between gap-4" data-animate>
            <h2 class="brush-banner {{ $screen ? 'text-5xl lg:text-6xl' : 'text-3xl lg:text-4xl' }}">Leaderboard</h2>

            <div class="flex rounded-2xl border border-brand-white/15 bg-brand-black/50 p-1" role="tablist" aria-label="Period">
                <button type="button" role="tab" class="lb-tab" :class="period === 'today' && 'is-active'"
                        :aria-selected="(period === 'today').toString()" @click="choose('today')">Today</button>
                <button type="button" role="tab" class="lb-tab" :class="period === 'all' && 'is-active'"
                        :aria-selected="(period === 'all').toString()" @click="choose('all')">All time</button>
            </div>
        </div>

        <div class="glass-panel flex-1 rounded-3xl p-4 lg:p-6" data-animate>
            {{-- Podium for the top 3 --}}
            <div class="mb-5 grid grid-cols-3 items-end gap-3" x-show="list.length" aria-hidden="true">
                <template x-for="slot in podium" :key="slot.place">
                    <div class="podium" :class="'podium-' + slot.place">
                        <template x-if="slot.row">
                            <div class="flex flex-col items-center gap-1 text-center">
                                <span class="podium-medal" x-text="slot.place"></span>
                                <span class="w-full truncate font-semibold" :class="screen ? 'text-2xl' : 'text-lg'" x-text="slot.row.name"></span>
                                <span class="font-display text-brand-gold" :class="screen ? 'text-6xl' : 'text-4xl'" x-text="slot.row.score"></span>
                            </div>
                        </template>
                    </div>
                </template>
            </div>

            {{-- Screen readers get the full list; the podium above is decorative --}}
            <ol class="sr-only" aria-label="Top scores">
                <template x-for="row in list" :key="'sr' + row.key">
                    <li x-text="row.position + '. ' + row.name + ', ' + row.score + ' points'"></li>
                </template>
            </ol>

            <ol class="flex flex-col gap-1.5" aria-hidden="true">
                <template x-for="row in rest" :key="row.key">
                    <li class="board-row" :class="{ 'is-new': fresh.has(row.key), 'text-2xl !py-3': screen }">
                        <span class="board-pos" :class="'pos-' + row.position" x-text="row.position"></span>
                        <span class="min-w-0 flex-1 truncate font-semibold" x-text="row.name"></span>
                        <span class="hidden min-w-0 truncate text-sm text-brand-white/50 md:inline" x-text="row.pizza"></span>
                        <span class="hidden font-mono text-sm text-brand-white/50 sm:inline" x-text="row.mobile"></span>
                        <span class="w-20 text-right font-display tabular-nums" :class="screen ? 'text-4xl' : 'text-2xl'" x-text="row.score"></span>
                    </li>
                </template>
            </ol>

            <p x-show="!list.length" x-cloak class="py-16 text-center font-display text-3xl tracking-wider text-brand-white/70">
                No scores yet <span x-show="period === 'today'">today</span> — be the first!
            </p>

            {{-- Server-rendered fallback when JavaScript is unavailable --}}
            <noscript>
                <ol class="flex flex-col gap-1.5">
                    @foreach ($rows[$period] as $row)
                        <li class="board-row"><span class="board-pos">{{ $row['position'] }}</span><span class="flex-1">{{ $row['name'] }}</span><span>{{ $row['mobile'] }}</span><span class="w-20 text-right">{{ $row['score'] }}</span></li>
                    @endforeach
                </ol>
            </noscript>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 text-sm text-brand-white/50" data-animate>
            <span>Updates every {{ $refresh }}s<span x-show="screen"> · switches between today and all time</span></span>
            @unless ($screen)
                <a href="{{ route('landing') }}" class="btn-brand min-h-0 px-8 py-3 text-2xl">Play now</a>
            @endunless
        </div>
    </section>
</x-game-layout>
