<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <x-brand-head title="Admin login" :entries="['resources/css/app.css', 'resources/js/admin.js']" />
        <meta name="robots" content="noindex, nofollow">
    </head>
    <body class="admin-body h-full font-body antialiased">
        <div class="flex min-h-full flex-col items-center justify-center gap-6 px-4 py-10">
            <a href="{{ route('landing') }}" class="flex flex-col items-center gap-3 text-center">
                <x-brand-logo variant="white" :height="56" />
                <span class="font-display text-3xl tracking-wider text-white">Digital <span class="text-brand-red">Game</span> · Admin</span>
            </a>

            <div class="admin-breeze w-full max-w-md rounded-2xl border border-white/10 bg-white p-6 text-gray-900 shadow-xl">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
