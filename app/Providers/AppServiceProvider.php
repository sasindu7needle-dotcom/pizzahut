<?php

namespace App\Providers;

use App\Services\SettingsService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One instance per request so settings are loaded/cached once.
        $this->app->singleton(SettingsService::class);
    }

    public function boot(): void
    {
        // Game API: a real round needs 2 calls; allow a little retry headroom.
        // Keyed by session cookie + IP so one kiosk doesn't throttle another.
        RateLimiter::for('game-api', fn (Request $request) => Limit::perMinute(12)
            ->by($request->session()->getId().'|'.$request->ip()));
    }
}
