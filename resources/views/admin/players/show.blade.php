@php $tz = config('game.display_timezone'); @endphp

<x-admin.layout :title="$player->name">
    <x-slot:actions>
        <x-admin.delete-button :action="route('admin.players.destroy', $player)"
                               :confirm="'Permanently delete '.$player->name.' and all of their games? This cannot be undone.'"
                               label="Delete player & data" />
    </x-slot:actions>

    <div class="grid gap-6 xl:grid-cols-[1fr_2fr]">
        <section class="admin-card">
            <h2 class="admin-card-title">Player</h2>
            <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm">
                <dt class="text-zinc-400">Name</dt><dd class="text-white">{{ $player->name }}</dd>
                <dt class="text-zinc-400">Mobile</dt><dd class="font-mono">{{ $player->mobile }}</dd>
                <dt class="text-zinc-400">Email</dt><dd>{{ $player->email ?: '—' }}</dd>
                <dt class="text-zinc-400">Age group</dt><dd>{{ $player->age_group ?: '—' }}</dd>
                <dt class="text-zinc-400">City</dt><dd>{{ $player->city ?: '—' }}</dd>
                <dt class="text-zinc-400">Terms</dt><dd>{{ $player->consent_terms ? 'Accepted' : 'No' }}</dd>
                <dt class="text-zinc-400">Marketing</dt><dd>{{ $player->consent_marketing ? 'Opted in' : 'Not opted in' }}</dd>
                <dt class="text-zinc-400">Registered</dt><dd>{{ $player->created_at->timezone($tz)->format('d M Y, H:i') }}</dd>
            </dl>
        </section>

        <section class="admin-card overflow-x-auto">
            <h2 class="admin-card-title">Games ({{ $sessions->count() }})</h2>
            <table class="admin-table">
                <thead><tr><th>Order</th><th>Pizza</th><th>Status</th><th class="text-right">Score</th><th class="text-right">Accuracy</th><th>Voucher</th><th>When</th></tr></thead>
                <tbody>
                    @forelse ($sessions as $s)
                        <tr>
                            <td><a href="{{ route('admin.sessions.show', $s) }}" class="font-mono text-brand-gold hover:underline">{{ $s->short_code }}</a></td>
                            <td>{{ $s->pizza?->name ?? '—' }}</td>
                            <td><x-admin.status-badge :status="$s->status" /></td>
                            <td class="text-right font-semibold tabular-nums">{{ $s->isCompleted() ? $s->score : '—' }}</td>
                            <td class="text-right tabular-nums">{{ $s->isCompleted() ? (float) $s->accuracy.'%' : '—' }}</td>
                            <td class="font-mono text-xs">{{ $s->voucher?->code ?? '—' }}</td>
                            <td class="whitespace-nowrap text-zinc-400">{{ ($s->finished_at ?? $s->created_at)->timezone($tz)->format('d M, H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-zinc-500">No games.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </div>
</x-admin.layout>
