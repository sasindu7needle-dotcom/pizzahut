@php
    $tz = config('game.display_timezone');
    $fmt = fn ($at) => $at?->timezone($tz)->format('d M Y, H:i:s') ?? '—';
    $duration = $session->started_at && $session->finished_at ? round($session->started_at->diffInMilliseconds($session->finished_at) / 1000, 1) : null;
    $events = collect($session->events ?? []);
@endphp

<x-admin.layout :title="'Order '.$session->short_code">
    <x-slot:actions>
        @if ($session->isCompleted())
            <form method="POST" action="{{ route('admin.sessions.leaderboard', $session) }}">
                @csrf @method('PATCH')
                <button type="submit" class="{{ $session->leaderboard_hidden ? 'admin-btn' : 'admin-btn-ghost' }}">
                    {{ $session->leaderboard_hidden ? 'Show on leaderboard' : 'Remove from leaderboard' }}
                </button>
            </form>
        @endif
    </x-slot:actions>

    <div class="grid gap-6 xl:grid-cols-[1fr_1fr_1fr]">
        <section class="admin-card">
            <h2 class="admin-card-title">Round</h2>
            <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm">
                <dt class="text-zinc-400">Player</dt><dd><a href="{{ route('admin.players.show', $session->player) }}" class="text-white hover:underline">{{ $session->player->name }}</a> <span class="font-mono text-zinc-400">{{ $session->player->mobile }}</span></dd>
                <dt class="text-zinc-400">Pizza</dt><dd>{{ $session->pizza?->name ?? '—' }}</dd>
                <dt class="text-zinc-400">Status</dt><dd><x-admin.status-badge :status="$session->status" /></dd>
                <dt class="text-zinc-400">Created</dt><dd>{{ $fmt($session->created_at) }}</dd>
                <dt class="text-zinc-400">Started</dt><dd>{{ $fmt($session->started_at) }}</dd>
                <dt class="text-zinc-400">Finished</dt><dd>{{ $fmt($session->finished_at) }} @if ($duration)<span class="text-zinc-500">({{ $duration }}s)</span>@endif</dd>
                <dt class="text-zinc-400">Round time</dt><dd>{{ $session->round_duration ? $session->round_duration.'s' : '—' }}</dd>
                <dt class="text-zinc-400">Leaderboard</dt><dd>{{ $session->isCompleted() ? ($session->leaderboard_hidden ? 'Hidden' : 'Shown') : '—' }}</dd>
                <dt class="text-zinc-400">Voucher</dt><dd class="font-mono">{{ $session->voucher?->code ?? '—' }} @if ($session->voucher?->redeemed_at)<span class="admin-badge is-green">redeemed</span>@endif</dd>
                <dt class="text-zinc-400">Device</dt><dd class="break-all text-xs text-zinc-400">{{ collect([$session->ip, \Illuminate\Support\Str::limit((string) $session->user_agent, 90)])->filter()->implode(' · ') ?: '—' }}</dd>
            </dl>
        </section>

        <section class="admin-card">
            <h2 class="admin-card-title">Score (server-calculated)</h2>
            @if ($session->isCompleted())
                <p class="text-5xl font-semibold tabular-nums text-white">{{ $session->score }}</p>
                @if ($session->isWinner())
                    <p class="mt-2 inline-flex rounded-full bg-amber-400/15 px-3 py-1 text-sm font-semibold text-amber-300">
                        🏆 Winner — {{ setting('win_reward') }} (cut-off {{ setting('win_threshold') }})
                    </p>
                @endif
                <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                    <div><dt class="text-zinc-400">Correct</dt><dd class="text-lg text-white">{{ $session->correct_count }}</dd></div>
                    <div><dt class="text-zinc-400">Wrong</dt><dd class="text-lg text-white">{{ $session->wrong_count }}</dd></div>
                    <div><dt class="text-zinc-400">Missed</dt><dd class="text-lg text-white">{{ $session->missed_count }}</dd></div>
                    <div><dt class="text-zinc-400">Accuracy</dt><dd class="text-lg text-white">{{ (float) $session->accuracy }}%</dd></div>
                    <div><dt class="text-zinc-400">Best combo</dt><dd class="text-lg text-white">{{ $session->best_combo }}</dd></div>
                    <div><dt class="text-zinc-400">Recipe bonus</dt><dd class="text-lg text-white">{{ $session->bonus_awarded ? 'Yes' : 'No' }}</dd></div>
                </dl>
                @if ($receipt)
                    <h3 class="mt-5 text-sm font-semibold text-zinc-300">Toppings vs recipe</h3>
                    <ul class="mt-2 space-y-1 text-sm">
                        @foreach ($receipt['toppings'] as $row)
                            <li class="flex items-center gap-2"><img src="{{ $row['ingredient']->icon_url }}" alt="" class="h-5 w-5">{{ $row['ingredient']->name }}<span class="ml-auto tabular-nums {{ $row['done'] ? 'text-emerald-300' : 'text-zinc-400' }}">{{ $row['count'] }}/{{ $row['required'] }}</span></li>
                        @endforeach
                    </ul>
                @endif
            @else
                <p class="text-zinc-400">This round was not completed, so it has no score.</p>
            @endif
        </section>

        <section class="admin-card">
            <h2 class="admin-card-title">Pizza as built</h2>
            @if ($session->pizza)
                <x-pizza-render :pizza="$session->pizza" :layout="$session->pizza_layout ?? []" :baked="$session->status === 'baked'" class="mx-auto w-full max-w-xs" />
            @endif
            <p class="mt-3 text-center text-sm text-zinc-400">{{ count($session->pizza_layout ?? []) }} toppings placed</p>
        </section>
    </div>

    @if ($events->isNotEmpty())
        <section class="admin-card" x-data="{ open: false }">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold text-white">Event log <span class="text-sm font-normal text-zinc-400">({{ $events->count() }} events — the score is recalculated from these)</span></h2>
                <button type="button" class="admin-btn-ghost admin-btn-sm" @click="open = !open" x-text="open ? 'Hide' : 'Show'">Show</button>
            </div>
            <div x-show="open" x-cloak class="mt-4 max-h-96 overflow-y-auto">
                @php $names = \App\Models\Ingredient::whereIn('id', $events->pluck('ingredient_id')->unique())->pluck('name', 'id'); @endphp
                <table class="admin-table">
                    <thead><tr><th class="text-right">Time</th><th>Item</th><th>Result</th></tr></thead>
                    <tbody>
                        @foreach ($events->sortBy('t') as $e)
                            <tr><td class="text-right font-mono text-xs text-zinc-400">{{ number_format($e['t'] / 1000, 2) }}s</td><td>{{ $names[$e['ingredient_id']] ?? '#'.$e['ingredient_id'] }}</td><td>{{ $e['result'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</x-admin.layout>
