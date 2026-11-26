{{--
    Official Pizza Hut logo.

    Renders the supplied brand file (admin override -> public/assets/brand/).
    When no official file exists yet, renders a clearly labelled placeholder
    box of the same footprint — NEVER a recreated/fake logo.

    Brand rules: no stretching, recolouring, rotation or effects. Height is
    the only sizing input; width is always auto to keep the aspect ratio.

    Usage: <x-brand-logo variant="white" :height="56" />
--}}
@props([
    'variant' => 'default',   // default | white (for dark/red backgrounds)
    'height' => 48,           // px
    'ratio' => 2.4,           // placeholder width/height ratio
])

@php
    $url = brand_asset($variant === 'white' ? 'logo_white' : 'logo')
        ?? ($variant === 'white' ? brand_asset('logo') : null);
    $minWidth = config('brand.logo.min_width');
    $clear = round($height * config('brand.logo.clear_space'));
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex shrink-0 items-center max-w-full']) }}
      style="padding: {{ $clear }}px 0;">
    @if ($url)
        {{-- max-height + max-width (both auto-sized) keep the aspect ratio while
             letting a wide logo shrink to fit narrow screens. --}}
        <img src="{{ $url }}"
             alt="{{ config('brand.name') }}"
             style="height: auto; width: auto; max-height: {{ $height }}px; max-width: 100%; min-width: {{ $minWidth }}px;"
             class="block select-none"
             draggable="false">
    @else
        <span role="img"
              aria-label="{{ config('brand.name') }} logo placeholder"
              class="brand-placeholder {{ $variant === 'white' ? 'border-white/60 text-white/80' : 'border-brand-red text-brand-red' }}"
              style="height: {{ $height }}px; width: {{ max($minWidth, round($height * $ratio)) }}px;">
            Pizza Hut<br>logo here
        </span>
    @endif
</span>
