@php $tz = config('game.display_timezone'); @endphp

<x-admin.layout title="Players">
    @include('admin.partials.filters', [
        'action' => route('admin.players.index'),
        'filters' => $filters,
        'placeholder' => 'Name, mobile, email or city',
        'export' => route('admin.players.export', request()->query()),
        'extra' => new \Illuminate\Support\HtmlString(view('admin.partials.select', [
            'name' => 'marketing', 'label' => 'Marketing consent', 'value' => $filters['marketing'] ?? '',
            'options' => ['' => 'Any', '1' => 'Opted in', '0' => 'Not opted in'],
        ])->render()),
    ])

    <section class="admin-card overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr><th>Name</th><th>Mobile</th><th>Email</th><th>Age / city</th><th class="text-right">Games</th><th class="text-right">Best</th><th>Marketing</th><th>Registered</th></tr>
            </thead>
            <tbody>
                @forelse ($players as $p)
                    <tr>
                        <td><a href="{{ route('admin.players.show', $p) }}" class="font-medium text-white hover:text-brand-gold hover:underline">{{ $p->name }}</a></td>
                        <td class="font-mono text-zinc-300">{{ $p->mobile }}</td>
                        <td class="max-w-[14rem] truncate text-zinc-400">{{ $p->email ?: '—' }}</td>
                        <td class="text-zinc-400">{{ collect([$p->age_group, $p->city])->filter()->implode(' · ') ?: '—' }}</td>
                        <td class="text-right tabular-nums">{{ $p->games_count }}</td>
                        <td class="text-right font-semibold tabular-nums">{{ $p->best_score ?? '—' }}</td>
                        <td>@if ($p->consent_marketing)<span class="admin-badge is-green">Yes</span>@else<span class="text-zinc-500">No</span>@endif</td>
                        <td class="whitespace-nowrap text-zinc-400">{{ $p->created_at->timezone($tz)->format('d M Y, H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-10 text-center text-zinc-500">No players match.</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $players->links('admin.partials.pagination') }}
    </section>
</x-admin.layout>
