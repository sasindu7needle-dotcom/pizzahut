{{-- Quick editor for the round length shown as "N-second pizza challenge" and used by the whole game. --}}
@php
    $current = (int) setting('round_duration');
    [$min, $max] = \App\Http\Controllers\Admin\SettingController::LIMITS['round_duration'];
    $presets = [30, 45, 60, 90, 120];
@endphp

<section class="admin-card" aria-labelledby="round-time-title"
         x-data="{ seconds: {{ (int) old('round_seconds', $current) }} }">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 id="round-time-title" class="admin-card-title !mb-1">Round time</h2>
            <p class="text-sm text-zinc-400">
                Currently <span class="font-semibold text-white">{{ $current }} seconds</span>.
                The start screen will read
                <span class="whitespace-nowrap rounded bg-brand-red px-2 py-0.5 text-xs font-bold uppercase tracking-wide text-white"><span x-text="seconds">{{ $current }}</span>-second pizza challenge</span>
            </p>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.settings.round-time') }}" class="mt-4 flex flex-wrap items-end gap-3">
        @csrf
        @method('PUT')

        <div class="flex flex-wrap gap-2" role="group" aria-label="Presets">
            @foreach ($presets as $p)
                <button type="button" @click="seconds = {{ $p }}"
                        class="admin-btn-ghost !px-3 tabular-nums"
                        :class="seconds == {{ $p }} ? '!border-brand-red !bg-brand-red/20 !text-white' : ''">{{ $p }}s</button>
            @endforeach
        </div>

        <div>
            <label for="round_seconds" class="admin-label">Custom (seconds)</label>
            <input id="round_seconds" name="round_seconds" type="number" step="1" min="{{ $min }}" max="{{ $max }}" required
                   x-model.number="seconds" class="admin-input w-32 tabular-nums @error('round_seconds') is-invalid @enderror">
        </div>

        <button type="submit" class="admin-btn">Save round time</button>
    </form>

    <p class="admin-help mt-2">
        Allowed {{ $min }}–{{ $max }} seconds. Applies to the next round that starts; rounds already in play keep their time.
        The timer warnings and the hard final phase scale to fit.
    </p>
    @error('round_seconds') <p class="mt-1 text-sm text-red-300">{{ $message }}</p> @enderror
</section>
