@php $tz = config('game.display_timezone'); @endphp

<x-admin.layout title="Game sessions">
    @include('admin.partials.filters', [
        'action' => route('admin.sessions.index'),
        'filters' => $filters,
        'placeholder' => 'Order no., player name or mobile',
        'export' => route('admin.sessions.export', request()->query()),
        'extra' => new \Illuminate\Support\HtmlString(
            view('admin.partials.select', [
                'name' => 'status', 'label' => 'Status', 'value' => $filters['status'] ?? '',
                'options' => ['' => 'Any'] + array_combine($statuses, array_map('ucfirst', $statuses)),
            ])->render().
            view('admin.partials.select', [
                'name' => 'pizza', 'label' => 'Pizza', 'value' => $filters['pizza'] ?? '',
                'options' => ['' => 'Any'] + $pizzas->pluck('name', 'id')->all(),
            ])->render()
        ),
    ])

    <section class="admin-card overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr><th>Order</th><th>Player</th><th>Pizza</th><th>Status</th><th class="text-right">Score</th><th class="text-right">Correct / wrong</th><th class="text-right">Accuracy</th><th>Board</th><th>Created</th></tr>
            </thead>
            <tbody>
                @forelse ($sessions as $s)
                    <tr>
                        <td><a href="{{ route('admin.sessions.show', $s) }}" class="font-mono text-brand-gold hover:underline">{{ $s->short_code }}</a></td>
                        <td>
                            <a href="{{ route('admin.players.show', $s->player) }}" class="text-white hover:underline">{{ $s->player->name }}</a>
                            <span class="block font-mono text-xs text-zinc-500">{{ $s->player->mobile }}</span>
                        </td>
                        <td class="text-zinc-300">{{ $s->pizza?->name ?? '—' }}</td>
                        <td><x-admin.status-badge :status="$s->status" /></td>
                        <td class="text-right font-semibold tabular-nums">{{ $s->isCompleted() ? $s->score : '—' }}</td>
                        <td class="text-right tabular-nums text-zinc-400">{{ $s->isCompleted() ? $s->correct_count.' / '.$s->wrong_count : '—' }}</td>
                        <td class="text-right tabular-nums text-zinc-400">{{ $s->isCompleted() ? (float) $s->accuracy.'%' : '—' }}</td>
                        <td>
                            @if ($s->isCompleted())
                                <span class="admin-badge {{ $s->leaderboard_hidden ? 'is-gray' : 'is-green' }}">{{ $s->leaderboard_hidden ? 'Hidden' : 'Shown' }}</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap text-zinc-400">{{ $s->created_at->timezone($tz)->format('d M, H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="py-10 text-center text-zinc-500">No sessions match.</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $sessions->links('admin.partials.pagination') }}
    </section>
</x-admin.layout>
