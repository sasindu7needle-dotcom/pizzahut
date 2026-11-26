<?php

namespace App\Http\Middleware;

use App\Models\GameSession;
use App\Services\GameSessionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A {session} UUID in the URL is only usable from the browser that created
 * it — stops players opening or replaying someone else's game.
 */
class EnsureGameSessionOwner
{
    public function __construct(private GameSessionService $sessions) {}

    public function handle(Request $request, Closure $next): Response
    {
        $session = $request->route('session');

        if (! $session instanceof GameSession || ! $this->sessions->owns($session, $request)) {
            if ($request->expectsJson()) {
                abort(403, 'This game session does not belong to you.');
            }

            return redirect()->route('landing')
                ->with('flash', 'That game has expired. Tap START to play!');
        }

        return $next($request);
    }
}
