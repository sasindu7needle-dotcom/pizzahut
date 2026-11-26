<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
            'game.owner' => \App\Http\Middleware\EnsureGameSessionOwner::class,
        ]);

        $middleware->web(append: [\App\Http\Middleware\SecurityHeaders::class]);

        // Behind a load balancer / cPanel proxy: trust X-Forwarded-* for HTTPS URLs.
        $middleware->trustProxies(at: '*');

        // Unauthenticated admin requests go to the admin login page.
        $middleware->redirectGuestsTo(fn () => route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
