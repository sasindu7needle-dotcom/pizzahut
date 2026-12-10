@php
    $fileHelp = [
        'logo_path' => 'Official Pizza Hut logo (SVG preferred, or PNG/WebP). Overrides public/assets/brand/pizzahut-logo.svg.',
        'logo_white_path' => 'White/reversed logo for dark & red backgrounds — used in the header, oven plaque and loading screen.',
        'key_visual_path' => 'Campaign key visual (JPG/PNG/WebP/SVG), also used as the share image.',
        'game_base_path' => 'Real empty pizza (crust + sauce, no toppings) shown under the falling toppings. Top-down, square, transparent PNG/WebP works best. Not set: a realistic drawn base is used.',
    ];
    $fileAsset = ['logo_path' => 'logo', 'logo_white_path' => 'logo_white', 'key_visual_path' => 'key_visual', 'game_base_path' => 'game_base'];
@endphp

<x-admin.layout title="Settings">
    <x-admin.round-time />

    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        @foreach ($groups as $group => $fields)
            <section class="admin-card">
                <h2 class="admin-card-title">{{ $groupLabels[$group] ?? ucfirst($group) }}</h2>

                <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($fields as $key => $f)
                        @php $value = old($key, $f['value']); @endphp

                        @if ($f['type'] === 'bool')
                            <label class="flex items-start gap-3 rounded-xl border border-white/10 p-3 text-sm">
                                <input type="hidden" name="{{ $key }}" value="0">
                                <input type="checkbox" name="{{ $key }}" value="1" class="admin-check mt-0.5" @checked($value)>
                                <span><span class="font-medium text-white">{{ $f['label'] }}</span>
                                    <span class="block text-xs text-zinc-500">Default: {{ $f['default'] ? 'on' : 'off' }}</span></span>
                            </label>

                        @elseif ($f['type'] === 'file')
                            @php $current = brand_asset($fileAsset[$key]); @endphp
                            <div class="rounded-xl border border-white/10 p-3 md:col-span-2 xl:col-span-1">
                                <span class="admin-label">{{ $f['label'] }}</span>
                                <div class="mb-3 grid h-24 place-items-center rounded-lg {{ $key === 'logo_path' ? 'bg-white' : 'bg-zinc-950' }}">
                                    @if ($current)
                                        <img src="{{ $current }}" alt="{{ $f['label'] }}" class="max-h-20 max-w-[90%] object-contain">
                                    @else
                                        <span class="text-center text-xs {{ $key === 'logo_path' ? 'text-zinc-500' : 'text-zinc-400' }}">Not supplied yet —<br>{{ $key === 'game_base_path' ? 'drawn base shown in the game' : 'placeholder shown in the game' }}</span>
                                    @endif
                                </div>
                                <input type="file" name="files[{{ $key }}]" accept="{{ match ($key) { 'key_visual_path' => 'image/*', 'game_base_path' => 'image/png,image/webp,image/jpeg', default => 'image/svg+xml,image/png,image/webp' } }}"
                                       class="block w-full text-sm text-zinc-300 file:mr-3 file:rounded-lg file:border-0 file:bg-white/10 file:px-3 file:py-2 file:text-sm file:text-white">
                                <p class="admin-help">{{ $fileHelp[$key] ?? '' }} Max 4 MB.</p>
                                @if (filled($f['value']))
                                    <label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="remove[{{ $key }}]" value="1" class="admin-check"> Remove uploaded file</label>
                                @endif
                                @error("files.$key") <p class="mt-1 text-sm text-red-300">{{ $message }}</p> @enderror
                            </div>

                        @elseif ($key === 'interaction_mode')
                            <div>
                                <label for="s-{{ $key }}" class="admin-label">{{ $f['label'] }}</label>
                                <select id="s-{{ $key }}" name="{{ $key }}" class="admin-input">
                                    <option value="tap" @selected($value === 'tap')>Tap — tap correct toppings</option>
                                    <option value="drag" @selected($value === 'drag')>Drag — drag toppings onto the pizza</option>
                                </select>
                            </div>

                        @else
                            <div>
                                <label for="s-{{ $key }}" class="admin-label">{{ $f['label'] }}</label>
                                <input id="s-{{ $key }}" name="{{ $key }}" value="{{ $value }}"
                                       @if ($f['type'] === 'int') type="number" step="1" @if ($f['limits']) min="{{ $f['limits'][0] }}" max="{{ $f['limits'][1] }}" @endif
                                       @elseif ($key === 'order_now_url') type="url" placeholder="https://…" @else type="text" @endif
                                       class="admin-input @error($key) is-invalid @enderror {{ $key === 'mobile_regex' ? 'font-mono' : '' }}">
                                <p class="admin-help">
                                    Default: <span class="font-mono">{{ $f['default'] === '' ? '(empty)' : $f['default'] }}</span>
                                    @if ($f['limits']) · {{ $f['limits'][0] }}–{{ $f['limits'][1] }} @endif
                                </p>
                                @error($key) <p class="mt-1 text-sm text-red-300">{{ $message }}</p> @enderror
                            </div>
                        @endif
                    @endforeach
                </div>
            </section>
        @endforeach

        <div class="sticky bottom-0 -mx-4 flex items-center gap-3 border-t border-white/10 bg-zinc-950/90 px-4 py-3 backdrop-blur lg:-mx-8 lg:px-8">
            <button type="submit" class="admin-btn">Save settings</button>
            <span class="text-sm text-zinc-500">Changes apply from the next screen the kiosk loads. Avoid changing timing while a round is in play.</span>
        </div>
    </form>

    <form method="POST" action="{{ route('admin.settings.reset') }}" onsubmit="return confirm('Restore every game setting to its default? Uploaded brand files are kept.')">
        @csrf
        <button type="submit" class="admin-btn-danger">Restore default game settings</button>
    </form>
</x-admin.layout>
