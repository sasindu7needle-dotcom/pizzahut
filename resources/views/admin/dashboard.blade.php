@php
    $tz = config('game.display_timezone');
    $tiles = [
        ['Games today', number_format($stats['gamesToday']), number_format($stats['gamesTotal']).' all time'],
        ['Players', number_format($stats['players']), number_format($stats['playersToday']).' new today'],
        ['Average score today', number_format($stats['avgToday']), number_format($stats['avgAll']).' all time'],
        ['Top score today', number_format($stats['topToday']), number_format($stats['topAll']).' all-time best'],
    ];
    $maxPlays = max(1, $pizzas->max('plays'));
    $peakHour = array_search(max($hourly['values']), $hourly['values'], true);
@endphp

<x-admin.layout title="Dashboard">
    <x-slot:actions>
        <a href="{{ route('admin.sessions.export', ['from' => now($tz)->format('Y-m-d')]) }}" class="admin-btn-ghost hidden sm:inline-flex">Export today (CSV)</a>
    </x-slot:actions>

    <dl class="grid grid-cols-2 gap-4 xl:grid-cols-4">
        @foreach ($tiles as [$label, $value, $sub])
            <div class="admin-stat">
                <dt>{{ $label }}</dt>
                <dd>{{ $value }}</dd>
                <p class="sub">{{ $sub }}</p>
            </div>
        @endforeach
    </dl>

    <x-admin.round-time />

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="admin-card" aria-labelledby="chart-hourly">
            <h2 id="chart-hourly" class="admin-card-title">
                Plays per hour today
                @if (max($hourly['values']) > 0)
                    <span class="ml-2 text-sm font-normal text-zinc-400">busiest: {{ $hourly['labels'][$peakHour] }}:00 ({{ $hourly['values'][$peakHour] }})</span>
                @endif
            </h2>
            <div class="h-64"><canvas data-chart='@json($hourly + ['label' => 'Plays'])' role="img" aria-label="Column chart of completed games per hour today"></canvas></div>
            <details class="mt-3 text-sm text-zinc-400">
                <summary class="cursor-pointer select-none">Show as table</summary>
                <table class="admin-table mt-2">
                    <thead><tr><th>Hour</th><th class="text-right">Plays</th></tr></thead>
                    <tbody>
                        @foreach ($hourly['labels'] as $i => $h)
                            @if ($hourly['values'][$i])<tr><td>{{ $h }}:00</td><td class="text-right tabular-nums">{{ $hourly['values'][$i] }}</td></tr>@endif
                        @endforeach
                    </tbody>
                </table>
            </details>
        </section>

        <section class="admin-card" aria-labelledby="chart-daily">
            <h2 id="chart-daily" class="admin-card-title">Plays per day <span class="text-sm font-normal text-zinc-400">last 14 days</span></h2>
            <div class="h-64"><canvas data-chart='@json($daily + ['label' => 'Plays'])' role="img" aria-label="Column chart of completed games per day for the last 14 days"></canvas></div>
            <details class="mt-3 text-sm text-zinc-400">
                <summary class="cursor-pointer select-none">Show as table</summary>
                <table class="admin-table mt-2">
                    <thead><tr><th>Day</th><th class="text-right">Plays</th></tr></thead>
                    <tbody>
                        @foreach ($daily['labels'] as $i => $d)
                            <tr><td>{{ $d }}</td><td class="text-right tabular-nums">{{ $daily['values'][$i] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        </section>
    </div>

    <div class="grid gap-6 xl:grid-cols-[1fr_2fr]">
        <section class="admin-card">
            <h2 class="admin-card-title">Most played pizzas</h2>
            <ul class="space-y-3">
                @forelse ($pizzas as $pizza)
                    <li>
                        <div class="flex justify-between text-sm">
                            <span class="{{ $pizza->is_active ? 'text-zinc-200' : 'text-zinc-500 line-through' }}">{{ $pizza->name }}</span>
                            <span class="tabular-nums text-zinc-300">{{ number_format($pizza->plays) }}</span>
                        </div>
                        <div class="mt-1 h-1.5 rounded-full bg-brand-red/15" aria-hidden="true">
                            <div class="h-1.5 rounded-full bg-brand-red" style="width: {{ round($pizza->plays / $maxPlays * 100) }}%"></div>
                        </div>
                    </li>
                @empty
                    <li class="text-zinc-500">No pizzas yet.</li>
                @endforelse
            </ul>

            <dl class="mt-6 grid grid-cols-2 gap-3 border-t border-white/10 pt-4 text-sm">
                <div><dt class="text-zinc-400">Vouchers left</dt><dd class="text-xl font-semibold text-white">{{ number_format($stats['vouchersLeft']) }}</dd></div>
                <div><dt class="text-zinc-400">Vouchers given</dt><dd class="text-xl font-semibold text-white">{{ number_format($stats['vouchersGiven']) }}</dd></div>
                <div class="col-span-2"><dt class="text-zinc-400">Rounds started but not finished today</dt><dd class="text-xl font-semibold text-white">{{ number_format($stats['abandoned']) }}</dd></div>
            </dl>
        </section>

        <section class="admin-card overflow-x-auto">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-base font-semibold text-white">Latest games</h2>
                <a href="{{ route('admin.sessions.index') }}" class="text-sm text-zinc-400 hover:text-white">All sessions →</a>
            </div>
            <table class="admin-table">
                <thead><tr><th>Order</th><th>Player</th><th>Pizza</th><th class="text-right">Score</th><th>Finished</th></tr></thead>
                <tbody>
                    @forelse ($recent as $s)
                        <tr>
                            <td><a href="{{ route('admin.sessions.show', $s) }}" class="font-mono text-brand-gold hover:underline">{{ $s->short_code }}</a></td>
                            <td>{{ $s->player->name }}</td>
                            <td class="text-zinc-400">{{ $s->pizza?->name }}</td>
                            <td class="text-right font-semibold tabular-nums">{{ $s->score }}</td>
                            <td class="whitespace-nowrap text-zinc-400">{{ $s->finished_at->timezone($tz)->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-zinc-500">No games played yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </div>
</x-admin.layout>
