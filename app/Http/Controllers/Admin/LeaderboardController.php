<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GameSession;
use App\Services\LeaderboardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Leaderboard management: see what the public sees, remove entries,
 * and "reset today" (hides today's entries; play records are kept).
 */
class LeaderboardController extends Controller
{
    public function index(Request $request, LeaderboardService $leaderboard): View
    {
        $period = LeaderboardService::normalisePeriod($request->query('period'));

        return view('admin.leaderboard', [
            'period' => $period,
            'board' => $leaderboard->top($period, 50),
            'hidden' => GameSession::completed()->where('leaderboard_hidden', true)
                ->with(['player', 'pizza'])->latest('finished_at')->take(50)->get(),
        ]);
    }

    public function resetToday(): RedirectResponse
    {
        $count = GameSession::completed()->today()->where('leaderboard_hidden', false)
            ->update(['leaderboard_hidden' => true]);

        return back()->with('status', "Today's leaderboard was reset ({$count} entries hidden). Scores stay in the game sessions list.");
    }

    public function restoreToday(): RedirectResponse
    {
        $count = GameSession::completed()->today()->where('leaderboard_hidden', true)
            ->update(['leaderboard_hidden' => false]);

        return back()->with('status', "{$count} of today's entries restored.");
    }
}
