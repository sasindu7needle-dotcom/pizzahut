{{--
    Base layout for every public (player-facing) screen.
    Usage:
        <x-game-layout title="Choose your pizza">
            ...
        </x-game-layout>
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <x-brand-head :title="$title ?? null" />
    <style>[x-cloak]{display:none!important}</style>
    @stack('head')
</head>
<body data-idle="{{ $idle ? 'on' : 'off' }}" class="kiosk-surface bg-brand-black text-brand-white font-body antialiased flex min-h-full flex-col overflow-x-hidden {{ $bodyClass ?? '' }}">

    {{-- Warm arcade backdrop with bokeh lights --}}
    <div class="ph-backdrop fixed inset-0 -z-10" aria-hidden="true">
        <span class="ph-bokeh left-[8%] top-[18%] h-40 w-40 text-brand-gold/25"></span>
        <span class="ph-bokeh left-[72%] top-[12%] h-56 w-56 text-brand-red/25 [animation-delay:-3s]"></span>
        <span class="ph-bokeh left-[40%] top-[62%] h-32 w-32 text-brand-gold/20 [animation-delay:-6s]"></span>
        <span class="ph-bokeh left-[86%] top-[64%] h-44 w-44 text-brand-red/20 [animation-delay:-9s]"></span>
        <span class="ph-bokeh left-[20%] top-[78%] h-24 w-24 text-brand-gold/25 [animation-delay:-4s]"></span>
    </div>

    <x-brand-header />

    @if (session('flash'))
        <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 5000)" x-show="show" x-transition.opacity
             role="status"
             class="fixed left-1/2 top-28 z-40 -translate-x-1/2 rounded-2xl border border-brand-gold/40 bg-brand-black/90 px-6 py-3 text-lg font-semibold shadow-glass backdrop-blur">
            {{ session('flash') }}
        </div>
    @endif

    <main id="main" class="relative z-10 flex min-h-0 flex-1 flex-col">
        {{ $slot }}
    </main>

    <x-brand-footer />

    @if ($idle)
        {{-- Kiosk idle warning (resources/js/core/idle.js) --}}
        <div id="ph-idle" class="fixed inset-0 z-[70] hidden place-items-center bg-brand-black/80 p-6 backdrop-blur-sm" role="alertdialog" aria-modal="true" aria-labelledby="ph-idle-title">
            <div class="glass-panel flex max-w-md flex-col items-center gap-5 rounded-3xl p-8 text-center">
                <p id="ph-idle-title" class="font-display text-5xl tracking-wider">Still there?</p>
                <p class="text-lg text-brand-white/80">Going back to the start in</p>
                <p class="font-display text-8xl text-brand-gold" data-idle-count>10</p>
                <button type="button" class="btn-brand" data-idle-stay>I'm still here!</button>
            </div>
        </div>
    @endif

    {{-- Branded page-transition wipe + initial loading screen --}}
    <div id="ph-transition" aria-hidden="true">
        <div class="ph-wipe-edge" style="left:-8vw"></div>
        <div class="ph-wipe"></div>
        <div class="ph-transition-content absolute inset-0 grid place-items-center">
            <div class="flex max-w-[85vw] flex-col items-center gap-6">
                <x-brand-logo variant="white" :height="96" />
                <div class="ph-spinner"></div>
            </div>
        </div>
    </div>

    @php
        $phConfig = [
            'soundOn' => (bool) setting('sound_on'),
            'idleTimeout' => (int) setting('idle_timeout'),
            'homeUrl' => url('/'),
            'resetUrl' => route('kiosk.reset'),
        ];
    @endphp
    <script>window.PH_CONFIG = {{ Js::from($phConfig) }};</script>
    @stack('scripts')
</body>
</html>
