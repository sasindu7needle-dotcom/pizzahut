<?php

namespace App\Http\Controllers;

use App\Models\GameSession;
use App\Models\Ingredient;
use App\Services\GameRoundService;
use App\Services\GameSessionService;
use App\Services\ReceiptBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Screens that belong to one game session (prepare -> play -> receipt ->
 * bake -> result, or play -> game-over below the win cut-off). Ownership is enforced by the game.owner middleware.
 */
class GameFlowController extends Controller
{
    /** Study the correct toppings, then a 3-2-1 countdown into the game. */
    public function prepare(GameSession $session): View|RedirectResponse
    {
        if (! $session->pizza_id) {
            return redirect()->route('choose');
        }

        if ($session->status !== GameSession::STATUS_REGISTERED) {
            return $this->resume($session);
        }

        $session->load('pizza.ingredients', 'player');

        return view('pages.prepare', [
            'session' => $session,
            'pizza' => $session->pizza,
            'avoid' => Ingredient::active()->distractors()->inRandomOrder()->take(4)->get(),
            'studySeconds' => (int) setting('prepare_seconds'),
        ]);
    }

    /** The 60-second round. The round itself starts via POST /api/game/{session}/start. */
    public function play(GameSession $session, GameRoundService $rounds): View|RedirectResponse
    {
        if (! $session->pizza_id) {
            return redirect()->route('choose');
        }

        if ($session->status !== GameSession::STATUS_REGISTERED) {
            return $this->resume($session);
        }

        $session->load('pizza.ingredients', 'player');

        return view('pages.play', [
            'session' => $session,
            'pizza' => $session->pizza,
            'preview' => $rounds->clientConfig($session),
            'sounds' => $this->soundFiles(),
        ]);
    }

    /**
     * Optional real audio files in public/assets/sounds/{name}.(mp3|ogg|wav).
     * Anything missing is synthesised in the browser.
     *
     * @return array<string, string> name => url
     */
    private function soundFiles(): array
    {
        $files = [];
        foreach (glob(public_path('assets/sounds/*.*')) ?: [] as $path) {
            if (in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['mp3', 'ogg', 'wav'], true)) {
                $files[pathinfo($path, PATHINFO_FILENAME)] = asset('assets/sounds/'.basename($path));
            }
        }

        return $files;
    }

    /**
     * End of the flow for a round below the win cut-off: score + play again.
     * No receipt, oven or result screen for these players.
     */
    public function over(GameSession $session, GameSessionService $sessions): View|RedirectResponse
    {
        if (! $session->endsWithoutWin()) {
            return $session->isCompleted()
                ? redirect()->route($session->status === GameSession::STATUS_BAKED ? 'result' : 'receipt', $session)
                : $this->resume($session);
        }

        $session->load('pizza.ingredients', 'player');

        return view('pages.game-over', [
            'session' => $session,
            'winThreshold' => (int) setting('win_threshold'),
            'canReplay' => $sessions->playBlockedReason($session->player->mobile) === null,
        ]);
    }

    /** Printed-style order receipt + the raw pizza exactly as built. */
    public function receipt(GameSession $session, ReceiptBuilder $receipts): View|RedirectResponse
    {
        if (! $session->isCompleted() || $session->endsWithoutWin()) {
            return $this->resume($session);
        }

        $session->load('pizza.ingredients', 'player');

        return view('pages.receipt', [
            'session' => $session,
            'pizza' => $session->pizza,
            'receipt' => $receipts->build($session),
        ]);
    }

    /** "Bake my pizza" — marks the order baked, then plays the oven. */
    public function startBake(GameSession $session): RedirectResponse
    {
        if (! $session->isCompleted() || $session->endsWithoutWin()) {
            return $this->resume($session);
        }

        if ($session->status === GameSession::STATUS_FINISHED) {
            $session->update(['status' => GameSession::STATUS_BAKED]);
        }

        return redirect()->route('bake', $session);
    }

    /** Oven cinematic (GSAP). Replays on reload; ends on the result screen. */
    public function bake(GameSession $session): View|RedirectResponse
    {
        if ($session->status !== GameSession::STATUS_BAKED || $session->endsWithoutWin()) {
            return $this->resume($session);
        }

        $session->load('pizza.ingredients', 'player');

        return view('pages.bake', [
            'session' => $session,
            'pizza' => $session->pizza,
            'bakeSeconds' => max(2, (int) setting('bake_seconds')),
            'sounds' => $this->soundFiles(),
            'canSkip' => (bool) (request()->user()?->isAdmin() || config('app.debug')),
            'isWinner' => $session->isWinner(),
            'winReward' => (string) setting('win_reward'),
        ]);
    }

    /** Send a player who reloads/backs into an old step to the right screen. */
    private function resume(GameSession $session): RedirectResponse
    {
        if ($session->endsWithoutWin()) {
            return redirect()->route('game-over', $session);
        }

        return match ($session->status) {
            GameSession::STATUS_FINISHED => redirect()->route('receipt', $session),
            GameSession::STATUS_BAKED => redirect()->route('result', $session),
            // A round can't be resumed after a reload (anti-cheat) — start over.
            GameSession::STATUS_STARTED => redirect()->route('landing')
                ->with('flash', 'That round was interrupted. Tap START to play again!'),
            default => redirect()->route('landing'),
        };
    }
}
