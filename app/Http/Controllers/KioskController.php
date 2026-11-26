<?php

namespace App\Http\Controllers;

use App\Services\GameSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class KioskController extends Controller
{
    /**
     * Idle timeout / "New player": forget this browser's player and games,
     * then back to the attract screen. Only clears the caller's own session.
     */
    public function reset(Request $request, GameSessionService $sessions): RedirectResponse
    {
        $sessions->forget($request);

        return redirect()->route('landing');
    }
}
