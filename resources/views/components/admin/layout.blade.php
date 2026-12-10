{{--
    Admin shell: dark sidebar with the Pizza Hut logo, top bar, flash messages.
    Usage: <x-admin.layout title="Pizzas"> … </x-admin.layout>
--}}
@props(['title' => 'Admin', 'actions' => null])

@php
    $nav = [
        ['Dashboard', 'dashboard', 'dashboard', 'M3 12l9-8 9 8M5 10v10h14V10'],
        ['Players', 'admin.players.index', 'admin.players.*', 'M16 14a4 4 0 10-8 0M12 10a3 3 0 100-6 3 3 0 000 6zM4 20a8 8 0 0116 0'],
        ['Game sessions', 'admin.sessions.index', 'admin.sessions.*', 'M4 6h16M4 12h16M4 18h10'],
        ['Leaderboard', 'admin.leaderboard.index', 'admin.leaderboard.*', 'M8 21h8M12 17v4M7 4h10v5a5 5 0 01-10 0zM17 6h3a3 3 0 01-3 3M7 6H4a3 3 0 003 3'],
        ['Pizzas', 'admin.pizzas.index', 'admin.pizzas.*', 'M12 3l9 16H3zM10 12h.01M14 15h.01M12 9h.01'],
        ['Ingredients', 'admin.ingredients.index', 'admin.ingredients.*', 'M12 21a9 9 0 100-18 9 9 0 000 18zM9 10h.01M15 10h.01M12 15h.01'],
        ['Vouchers', 'admin.vouchers.index', 'admin.vouchers.*', 'M3 8h18v3a2 2 0 000 4v3H3v-3a2 2 0 000-4zM10 8v10'],
        ['Settings', 'admin.settings.edit', 'admin.settings.*', 'M12 15a3 3 0 100-6 3 3 0 000 6zM19.4 15a1.7 1.7 0 00.3 1.8l.1.1a2 2 0 11-2.8 2.8l-.1-.1a1.7 1.7 0 00-1.8-.3 1.7 1.7 0 00-1 1.5V21a2 2 0 11-4 0v-.1a1.7 1.7 0 00-1.1-1.5 1.7 1.7 0 00-1.8.3l-.1.1a2 2 0 11-2.8-2.8l.1-.1a1.7 1.7 0 00.3-1.8 1.7 1.7 0 00-1.5-1H3a2 2 0 110-4h.1a1.7 1.7 0 001.5-1.1 1.7 1.7 0 00-.3-1.8l-.1-.1a2 2 0 112.8-2.8l.1.1a1.7 1.7 0 001.8.3H9a1.7 1.7 0 001-1.5V3a2 2 0 114 0v.1a1.7 1.7 0 001 1.5 1.7 1.7 0 001.8-.3l.1-.1a2 2 0 112.8 2.8l-.1.1a1.7 1.7 0 00-.3 1.8V9a1.7 1.7 0 001.5 1H21a2 2 0 110 4h-.1a1.7 1.7 0 00-1.5 1z'],
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <x-brand-head :title="$title.' · Admin'" :entries="['resources/css/app.css', 'resources/js/admin.js']" />
    <meta name="robots" content="noindex, nofollow">
    <style>[x-cloak]{display:none!important}</style>
</head>
<body class="admin-body h-full font-body antialiased" x-data="{ nav: false }">
    <div class="flex min-h-full">
        {{-- Sidebar --}}
        <aside class="admin-sidebar" :class="nav && 'is-open'">
            {{-- Stacked so a wide official logo never pushes the title out of the 16rem sidebar --}}
            <div class="flex min-w-0 shrink-0 flex-col items-start gap-1.5 overflow-hidden border-b border-white/10 px-5 py-4">
                <x-brand-logo variant="white" :height="32" />
                <span class="font-display text-lg leading-none tracking-wider text-white">Digital <span class="text-brand-red">Game</span></span>
            </div>

            <nav class="flex-1 space-y-1 p-3" aria-label="Admin">
                @foreach ($nav as [$label, $route, $pattern, $icon])
                    <a href="{{ route($route) }}" @class(['admin-nav', 'is-active' => request()->routeIs($pattern)])
                       @if (request()->routeIs($pattern)) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                        {{ $label }}
                    </a>
                @endforeach
            </nav>

            <div class="space-y-1 border-t border-white/10 p-3 text-sm">
                <a href="{{ route('landing') }}" target="_blank" rel="noopener" class="admin-nav">Open kiosk <span aria-hidden="true">↗</span></a>
                <a href="{{ route('leaderboard', ['screen' => 1]) }}" target="_blank" rel="noopener" class="admin-nav">Big-screen leaderboard <span aria-hidden="true">↗</span></a>
                <a href="{{ route('profile.edit') }}" @class(['admin-nav', 'is-active' => request()->routeIs('profile.*')])>{{ Auth::user()->name }} · Profile</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="admin-nav w-full text-left">Log out</button>
                </form>
            </div>
        </aside>
        <div class="fixed inset-0 z-30 bg-black/60 lg:hidden" x-show="nav" x-cloak @click="nav = false"></div>

        {{-- Main --}}
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 flex items-center gap-3 border-b border-white/10 bg-zinc-950/85 px-4 py-3 backdrop-blur lg:px-8">
                <button type="button" class="admin-btn-ghost lg:hidden" @click="nav = true" aria-label="Open menu">☰</button>
                <h1 class="min-w-0 flex-1 truncate text-xl font-semibold text-white">{{ $title }}</h1>
                {{ $actions }}
            </header>

            <main class="flex-1 space-y-6 p-4 lg:p-8">
                @if (session('status'))
                    <div class="admin-alert is-success" role="status">{{ session('status') }}</div>
                @endif
                @if (session('error'))
                    <div class="admin-alert is-error" role="alert">{{ session('error') }}</div>
                @endif
                @if ($errors->any())
                    <div class="admin-alert is-error" role="alert">
                        <p class="font-semibold">Please fix the highlighted fields.</p>
                        <ul class="mt-1 list-inside list-disc text-sm">
                            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                        </ul>
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>
