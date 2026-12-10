<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\FinishGameRequest;
use App\Models\GameSession;
use App\Services\GameRoundService;
use Illuminate\Http\JsonResponse;

class GameApiController extends Controller
{
    public function __construct(private GameRoundService $rounds) {}

    /** POST /api/game/{session}/start */
    public function start(GameSession $session): JsonResponse
    {
        return response()->json($this->rounds->start($session));
    }

    /** POST /api/game/{session}/finish */
    public function finish(FinishGameRequest $request, GameSession $session): JsonResponse
    {
        $session = $this->rounds->finish($session, $request->events(), $request->layout());

        return response()->json([
            'score' => $session->score,
            'correct' => $session->correct_count,
            'wrong' => $session->wrong_count,
            'missed' => $session->missed_count,
            'best_combo' => $session->best_combo,
            'accuracy' => (float) $session->accuracy,
            'bonus' => $session->bonus_awarded,
            // Below the win cut-off: straight to the short end screen.
            'redirect' => $session->endsWithoutWin()
                ? route('game-over', $session)
                : route('receipt', $session),
        ]);
    }
}
