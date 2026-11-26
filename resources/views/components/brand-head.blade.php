{{--
    Shared <head> contents for every page (public + admin):
    title, meta, favicon, Open Graph, fonts, brand CSS variables, Vite.
--}}
@props(['title' => null, 'entries' => ['resources/css/app.css', 'resources/js/app.js']])

@php
    $pageTitle = $title ? $title.' · '.config('brand.page_title') : config('brand.page_title');
    $favicon = brand_asset('favicon');
    $ogImage = brand_asset('og_image') ?? brand_asset('key_visual');
    $fonts = config('brand.fonts');
@endphp

<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="{{ config('brand.colors.black') }}">
<meta name="description" content="{{ config('brand.name') }} {{ config('brand.campaign_title') }} — {{ config('brand.tagline') }}">

<title>{{ $pageTitle }}</title>

@if ($favicon)
    <link rel="icon" href="{{ $favicon }}">
    <link rel="apple-touch-icon" href="{{ $favicon }}">
@endif

{{-- Open Graph --}}
<meta property="og:type" content="website">
<meta property="og:title" content="{{ $pageTitle }}">
<meta property="og:description" content="{{ config('brand.tagline') }}">
<meta property="og:url" content="{{ url()->current() }}">
@if ($ogImage)
    <meta property="og:image" content="{{ $ogImage }}">
@endif

{{-- Fonts: Bangers + Poppins are bundled (app.css); official brand files below; optional Google Fonts --}}
@if (filled($fonts['google_fonts_url'] ?? null))
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="{{ $fonts['google_fonts_url'] }}" media="print" onload="this.media='all'">
@endif

<script>document.documentElement.classList.add('js');</script>

<style>
    @foreach ($fonts['local_files'] as $font)
        @font-face {
            font-family: "{{ $font['family'] }}";
            src: url("{{ asset($font['src']) }}") format("woff2");
            font-weight: {{ $font['weight'] ?? 400 }};
            font-display: swap;
        }
    @endforeach
    :root {
        {!! brand_color_vars() !!}
        --font-display: "{{ $fonts['display'] }}";
        --font-body: "{{ $fonts['body'] }}";
    }
</style>

@vite($entries)
