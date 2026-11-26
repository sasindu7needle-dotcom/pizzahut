{{--
    Header bar shown on every public screen:
    [Pizza Hut logo] | DIGITAL GAME            PLAY. CHOOSE. TOP IT!  [🔊]
    Black bar with red brush-stroke accents.
--}}
@php
    // "Play. Choose. Top it!" -> last phrase highlighted in red.
    $parts = preg_split('/(?<=\.)\s+/', strtoupper(config('brand.tagline')));
    $last = array_pop($parts);
    [$campaignFirst, $campaignLast] = array_pad(explode(' ', strtoupper(config('brand.campaign_title')), 2), 2, '');
@endphp

<header class="relative z-30 overflow-hidden bg-brand-black border-b-4 border-brand-red shadow-[0_6px_24px_rgb(0_0_0/.6)]">
    {{-- Brush-stroke accents --}}
    <svg class="pointer-events-none absolute inset-0 h-full w-full" viewBox="0 0 1600 120" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 108 C 300 96, 520 118, 760 104 S 1200 92, 1600 110 L1600 120 L0 120Z" fill="rgb(var(--brand-red))" opacity=".9"/>
        <path d="M1080 0 L1180 0 L1010 120 L960 120Z" fill="rgb(var(--brand-red))" opacity=".55"/>
        <path d="M1210 0 L1250 0 L1090 120 L1070 120Z" fill="rgb(var(--brand-red))" opacity=".35"/>
        <path d="M640 78 C 760 70, 900 66, 1010 74" stroke="rgb(var(--brand-red))" stroke-width="5" fill="none" stroke-linecap="round" opacity=".85"/>
    </svg>

    <div class="relative mx-auto flex h-16 max-w-[1920px] items-center gap-3 px-4 sm:h-20 sm:gap-5 sm:px-8 xl:h-24">
        <a href="{{ url('/') }}" class="flex items-center" aria-label="{{ config('brand.name') }} — home">
            <x-brand-logo variant="white" :height="26" class="sm:hidden" />
            <x-brand-logo variant="white" :height="44" class="hidden sm:inline-flex" />
        </a>

        <span class="h-10 w-[3px] rounded-full bg-brand-white/70 sm:h-14" aria-hidden="true"></span>

        <h1 class="font-display text-2xl leading-none tracking-wider text-brand-white sm:text-4xl xl:text-5xl">
            {{ $campaignFirst }} <span class="text-brand-red">{{ $campaignLast }}</span>
        </h1>

        <p class="ml-auto hidden text-right font-display leading-[0.95] tracking-wider text-brand-white md:block md:text-xl xl:text-3xl -rotate-3">
            {{ implode(' ', $parts) }}<br>
            <span class="text-brand-red">{{ $last }}</span>
        </p>

        {{-- Kiosk fullscreen toggle --}}
        <button type="button"
                x-data
                x-show="$store.fullscreen.supported"
                @click="$store.fullscreen.toggle()"
                class="ml-auto hidden h-12 w-12 shrink-0 place-items-center rounded-full border border-brand-white/20 bg-brand-white/5 transition active:scale-90 sm:grid sm:h-14 sm:w-14 md:ml-4"
                :aria-label="$store.fullscreen.active ? 'Exit full screen' : 'Full screen'"
                :aria-pressed="$store.fullscreen.active.toString()">
            <svg x-show="!$store.fullscreen.active" viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg>
            <svg x-show="$store.fullscreen.active" x-cloak viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5"/></svg>
        </button>

        <button type="button"
                x-data
                @click="$store.sound.toggle()"
                class="ml-auto grid h-12 w-12 shrink-0 place-items-center rounded-full border border-brand-white/20 bg-brand-white/5 text-xl transition active:scale-90 sm:ml-0 sm:h-14 sm:w-14"
                :aria-label="$store.sound.on ? 'Mute sounds' : 'Unmute sounds'"
                :aria-pressed="(!$store.sound.on).toString()">
            <span x-show="$store.sound.on" aria-hidden="true">🔊</span>
            <span x-show="!$store.sound.on" x-cloak aria-hidden="true">🔇</span>
        </button>
    </div>
</header>
