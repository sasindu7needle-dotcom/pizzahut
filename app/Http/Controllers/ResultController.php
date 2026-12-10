<?php

namespace App\Http\Controllers;

use App\Models\GameSession;
use App\Services\GameSessionService;
use App\Services\LeaderboardService;
use App\Services\VoucherService;
use App\Support\QrCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Final screen: score, stars, rank, leaderboard, voucher, play again.
 */
class ResultController extends Controller
{
    public function __construct(
        private LeaderboardService $leaderboard,
        private GameSessionService $sessions,
        private VoucherService $vouchers,
    ) {}

    public function show(GameSession $session): View|RedirectResponse
    {
        if (! $session->isCompleted()) {
            return redirect()->route('landing');
        }

        if ($session->endsWithoutWin()) {
            return redirect()->route('game-over', $session);
        }

        $session->load('pizza.ingredients', 'player');
        $period = $session->finishedToday() ? LeaderboardService::TODAY : LeaderboardService::ALL;
        $claim = $this->vouchers->claim($session);

        return view('pages.result', [
            'session' => $session,
            'stars' => $this->leaderboard->stars($session),
            'period' => $period,
            'rank' => $session->leaderboard_hidden ? null : $this->leaderboard->rank($session, $period),
            'players' => $this->leaderboard->playerCount($period),
            'board' => $this->leaderboard->top($period),
            'voucher' => $claim['voucher'],
            'voucherStatus' => $claim['status'],
            'voucherThreshold' => (int) setting('voucher_threshold'),
            'vouchersEnabled' => (bool) setting('vouchers_enabled'),
            'isWinner' => $session->isWinner(),
            'winEnabled' => (bool) setting('win_enabled'),
            'winThreshold' => (int) setting('win_threshold'),
            'winReward' => (string) setting('win_reward'),
            'canReplay' => $this->sessions->playBlockedReason($session->player->mobile) === null,
            'qr' => setting('result_qr_enabled') ? QrCode::svg(route('share', $session)) : null,
            'orderNowUrl' => setting('order_now_url'),
        ]);
    }

    /** "Play again" as the same player — straight back to pizza selection. */
    public function playAgain(GameSession $session, Request $request): RedirectResponse
    {
        $session->loadMissing('player');

        if ($reason = $this->sessions->playBlockedReason($session->player->mobile)) {
            $back = $session->endsWithoutWin() ? 'game-over' : 'result';

            return redirect()->route($back, $session)->with('flash', $reason);
        }

        $this->sessions->openSession($session->player, $request);

        return redirect()->route('choose');
    }

    /** Public, shareable result (QR target). No mobile number, first name only. */
    public function share(GameSession $session): View
    {
        abort_unless($session->isCompleted() && ! $session->leaderboard_hidden, 404);

        $session->load('pizza.ingredients', 'player');

        return view('pages.share', [
            'session' => $session,
            'stars' => $this->leaderboard->stars($session),
            'orderNowUrl' => setting('order_now_url'),
        ]);
    }
}
