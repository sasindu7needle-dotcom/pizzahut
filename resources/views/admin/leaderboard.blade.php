@php $tz = config('game.display_timezone'); @endphp

<x-admin.layout title="Leaderboard">
    <x-slot:actions>
        <a href="{{ route('leaderboard', ['screen' => 1]) }}" target="_blank" rel="noopener" class="admin-btn-ghost hidden sm:inline-flex">Open big screen ↗</a>
    </x-slot:actions>

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex rounded-xl border border-white/10 bg-zinc-900 p-1" role="tablist">
            @foreach (['today' => 'Today', 'all' => 'All time'] as $key => $label)
                <a href="{{ route('admin.leaderboard.index', ['period' => $key]) }}" role="tab" aria-selected="{{ $period === $key ? 'true' : 'false' }}"
                   class="rounded-lg px-4 py-1.5 text-sm font-semibold {{ $period === $key ? 'bg-brand-red text-white' : 'text-zinc-400 hover:text-white' }}">{{ $label }}</a>
            @endforeach
        </div>

        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('admin.leaderboard.reset') }}"
                  onsubmit="return confirm('Hide every entry from today\'s leaderboard? Scores stay in the game sessions list and can be restored.')">
                @csrf
                <button type="submit" class="admin-btn-danger">Reset today's leaderboard</button>
            </form>
            <form method="POST" action="{{ route('admin.leaderboard.restore') }}">
                @csrf
                <button type="submit" class="admin-btn-ghost">Restore today's entries</button>
            </form>
        </div>
    </div>

    <p class="text-sm text-zinc-400">Each player appears once with their best score, exactly as the public sees it. Removing an entry hides that one game; the player's next-best game may then appear.</p>

    <section class="admin-card overflow-x-auto">
        <table class="admin-table">
            <thead><tr><th class="w-12">#</th><th>Player</th><th>Mobile</th><th>Pizza</th><th class="text-right">Score</th><th class="text-right">Accuracy</th><th>Order</th><th>Finished</th><th></th></tr></thead>
            <tbody>
                @forelse ($board as $s)
                    <tr>
                        <td class="font-semibold tabular-nums">{{ $s->position }}</td>
                        <td class="text-white">{{ $s->player->name }}</td>
                        <td class="font-mono text-zinc-400">{{ $s->player->mobile }}</td>
                        <td class="text-zinc-400">{{ $s->pizza?->name }}</td>
                        <td class="text-right font-semibold tabular-nums">{{ $s->score }}</td>
                        <td class="text-right tabular-nums text-zinc-400">{{ (float) $s->accuracy }}%</td>
                        <td><a href="{{ route('admin.sessions.show', $s->uuid) }}" class="font-mono text-brand-gold hover:underline">{{ $s->short_code }}</a></td>
                        <td class="whitespace-nowrap text-zinc-400">{{ \Illuminate\Support\Carbon::parse($s->finished_at)->timezone($tz)->format('d M, H:i') }}</td>
                        <td class="text-right">
                            <form method="POST" action="{{ route('admin.sessions.leaderboard', $s->uuid) }}"
                                  onsubmit="return confirm('Remove {{ $s->short_code }} from the leaderboard?')">
                                @csrf @method('PATCH')
                                <button type="submit" class="admin-btn-danger admin-btn-sm">Remove</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="py-10 text-center text-zinc-500">No entries {{ $period === 'today' ? 'today' : 'yet' }}.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    @if ($hidden->isNotEmpty())
        <section class="admin-card overflow-x-auto">
            <h2 class="admin-card-title">Removed entries</h2>
            <table class="admin-table">
                <thead><tr><th>Player</th><th class="text-right">Score</th><th>Order</th><th>Finished</th><th></th></tr></thead>
                <tbody>
                    @foreach ($hidden as $s)
                        <tr class="opacity-70">
                            <td>{{ $s->player->name }} <span class="font-mono text-xs text-zinc-500">{{ $s->player->mobile }}</span></td>
                            <td class="text-right tabular-nums">{{ $s->score }}</td>
                            <td class="font-mono text-xs">{{ $s->short_code }}</td>
                            <td class="whitespace-nowrap text-zinc-400">{{ $s->finished_at->timezone($tz)->format('d M, H:i') }}</td>
                            <td class="text-right">
                                <form method="POST" action="{{ route('admin.sessions.leaderboard', $s) }}">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="admin-btn-ghost admin-btn-sm">Restore</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endif
</x-admin.layout>
