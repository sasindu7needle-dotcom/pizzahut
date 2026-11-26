@php $tz = config('game.display_timezone'); @endphp

<x-admin.layout title="Vouchers">
    @unless ($enabled)
        <div class="admin-alert is-error">
            Vouchers are <strong>switched off</strong>, so players won't receive codes.
            Turn on “Give voucher codes” in <a href="{{ route('admin.settings.edit') }}" class="underline">Settings</a>.
        </div>
    @endunless

    <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="admin-stat"><dt>Available</dt><dd>{{ number_format($counts['available']) }}</dd><p class="sub">ready to hand out</p></div>
        <div class="admin-stat"><dt>Given, not redeemed</dt><dd>{{ number_format($counts['assigned']) }}</dd></div>
        <div class="admin-stat"><dt>Redeemed</dt><dd>{{ number_format($counts['redeemed']) }}</dd></div>
        <div class="admin-stat"><dt>Score needed</dt><dd>{{ number_format($threshold) }}</dd><p class="sub">one voucher per player</p></div>
    </dl>

    <div class="grid gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('admin.vouchers.generate') }}" class="admin-card space-y-4">
            @csrf
            <h2 class="admin-card-title !mb-0">Generate codes</h2>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="count" class="admin-label">How many</label>
                    <input id="count" type="number" name="count" min="1" max="5000" value="{{ old('count', 100) }}" class="admin-input" required>
                </div>
                <div>
                    <label for="prefix" class="admin-label">Prefix</label>
                    <input id="prefix" name="prefix" maxlength="6" value="{{ old('prefix', 'PH') }}" class="admin-input font-mono uppercase">
                </div>
            </div>
            <p class="admin-help">Creates codes like <span class="font-mono">PH-7K2Q-9MXA</span> (no 0/O/1/I).</p>
            <button type="submit" class="admin-btn">Generate</button>
        </form>

        <form method="POST" action="{{ route('admin.vouchers.import') }}" enctype="multipart/form-data" class="admin-card space-y-4">
            @csrf
            <h2 class="admin-card-title !mb-0">Import codes</h2>
            <div>
                <label for="codes" class="admin-label">Paste codes (one per line)</label>
                <textarea id="codes" name="codes" rows="3" class="admin-input font-mono" placeholder="PIZZA-0001&#10;PIZZA-0002">{{ old('codes') }}</textarea>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <input type="file" name="file" accept=".csv,.txt,text/csv,text/plain" class="text-sm text-zinc-300 file:mr-3 file:rounded-lg file:border-0 file:bg-white/10 file:px-3 file:py-2 file:text-sm file:text-white">
                <button type="submit" class="admin-btn">Import</button>
            </div>
            <p class="admin-help">CSV: codes in the first column; a “code” header row is skipped. Duplicates are ignored.</p>
        </form>
    </div>

    @include('admin.partials.filters', [
        'action' => route('admin.vouchers.index'),
        'filters' => $filters,
        'placeholder' => 'Code, player name or mobile',
        'dates' => false,
        'export' => route('admin.vouchers.export', request()->query()),
        'extra' => new \Illuminate\Support\HtmlString(view('admin.partials.select', [
            'name' => 'status', 'label' => 'Status', 'value' => $filters['status'] ?? '',
            'options' => ['' => 'Any', 'available' => 'Available', 'assigned' => 'Given, not redeemed', 'redeemed' => 'Redeemed'],
        ])->render()),
    ])

    <section class="admin-card overflow-x-auto">
        <table class="admin-table">
            <thead><tr><th>Code</th><th>Status</th><th>Player</th><th class="text-right">Score</th><th>Given</th><th>Redeemed</th><th></th></tr></thead>
            <tbody>
                @forelse ($vouchers as $v)
                    @php $s = $v->gameSession; @endphp
                    <tr>
                        <td class="font-mono text-white">{{ $v->code }}</td>
                        <td>
                            @if ($v->redeemed_at)<span class="admin-badge is-green">Redeemed</span>
                            @elseif ($s)<span class="admin-badge is-gold">Given</span>
                            @else<span class="admin-badge is-gray">Available</span>@endif
                        </td>
                        <td>
                            @if ($s)
                                <a href="{{ route('admin.sessions.show', $s) }}" class="hover:underline">{{ $s->player?->name }}</a>
                                <span class="block font-mono text-xs text-zinc-500">{{ $s->player?->mobile }} · {{ $s->short_code }}</span>
                            @else <span class="text-zinc-500">—</span> @endif
                        </td>
                        <td class="text-right tabular-nums">{{ $s?->score ?? '—' }}</td>
                        <td class="whitespace-nowrap text-zinc-400">{{ $v->assigned_at?->timezone($tz)->format('d M, H:i') ?? '—' }}</td>
                        <td class="whitespace-nowrap text-zinc-400">{{ $v->redeemed_at?->timezone($tz)->format('d M, H:i') ?? '—' }}</td>
                        <td class="whitespace-nowrap text-right">
                            @if ($s)
                                <form method="POST" action="{{ route('admin.vouchers.redeem', $v) }}" class="inline">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="admin-btn-ghost admin-btn-sm">{{ $v->redeemed_at ? 'Undo redeem' : 'Mark redeemed' }}</button>
                                </form>
                            @else
                                <x-admin.delete-button :action="route('admin.vouchers.destroy', $v)" :confirm="'Delete code '.$v->code.'?'" class="admin-btn-sm" />
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-10 text-center text-zinc-500">No vouchers yet — generate or import some above.</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $vouchers->links('admin.partials.pagination') }}
    </section>
</x-admin.layout>
