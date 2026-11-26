<?php

namespace App\Http\Controllers;

use App\Services\LeaderboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Public leaderboard. ?period=today|all, ?screen=1 for the big-screen
 * layout (auto-refresh + alternating today / all-time).
 */
class LeaderboardController extends Controller
{
    public function __construct(private LeaderboardService $leaderboard) {}

    public function index(Request $request): View
    {
        return view('pages.leaderboard', [
            'period' => LeaderboardService::normalisePeriod($request->query('period')),
            'rows' => $this->payload(),
            'screen' => $request->boolean('screen'),
            'refresh' => max(5, (int) setting('leaderboard_refresh')),
        ]);
    }

    public function data(): JsonResponse
    {
        return response()->json($this->payload())->header('Cache-Control', 'no-store');
    }

    private function payload(): array
    {
        return [
            LeaderboardService::TODAY => $this->leaderboard->rows(LeaderboardService::TODAY),
            LeaderboardService::ALL => $this->leaderboard->rows(LeaderboardService::ALL),
        ];
    }
}
