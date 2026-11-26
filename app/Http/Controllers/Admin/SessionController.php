<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GameSession;
use App\Models\Pizza;
use App\Services\ReceiptBuilder;
use App\Support\Csv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SessionController extends Controller
{
    public const STATUSES = [
        GameSession::STATUS_REGISTERED, GameSession::STATUS_STARTED,
        GameSession::STATUS_FINISHED, GameSession::STATUS_BAKED,
    ];

    public function index(Request $request): View
    {
        return view('admin.sessions.index', [
            'sessions' => $this->query($request)->paginate(25)->withQueryString(),
            'filters' => $request->only('q', 'from', 'to', 'status', 'pizza'),
            'pizzas' => Pizza::orderBy('name')->get(['id', 'name']),
            'statuses' => self::STATUSES,
        ]);
    }

    public function show(GameSession $session, ReceiptBuilder $receipts): View
    {
        $session->load(['player', 'pizza.ingredients', 'voucher']);

        return view('admin.sessions.show', [
            'session' => $session,
            'receipt' => $session->isCompleted() && $session->pizza ? $receipts->build($session) : null,
        ]);
    }

    /** Hide / show one entry on the public leaderboard. */
    public function toggleLeaderboard(GameSession $session): RedirectResponse
    {
        $session->update(['leaderboard_hidden' => ! $session->leaderboard_hidden]);

        return back()->with('status', $session->leaderboard_hidden
            ? "{$session->short_code} removed from the leaderboard."
            : "{$session->short_code} is back on the leaderboard.");
    }

    public function export(Request $request): StreamedResponse
    {
        $tz = config('game.display_timezone');
        $fmt = fn ($at) => $at?->timezone($tz)->format('Y-m-d H:i:s') ?? '';

        return Csv::download('game-sessions-'.now($tz)->format('Ymd-His').'.csv', [
            'Order no.', 'Player', 'Mobile', 'Pizza', 'Status', 'Score', 'Correct', 'Wrong', 'Missed',
            'Accuracy %', 'Best combo', 'Recipe bonus', 'On leaderboard', 'Voucher', 'Started', 'Finished', 'IP',
        ], function (callable $write) use ($request, $fmt) {
            $this->query($request)->with('voucher')->chunk(500, function ($sessions) use ($write, $fmt) {
                foreach ($sessions as $s) {
                    $write([
                        $s->short_code, $s->player?->name, $s->player?->mobile, $s->pizza?->name, $s->status,
                        $s->score, $s->correct_count, $s->wrong_count, $s->missed_count, (float) $s->accuracy,
                        $s->best_combo, $s->bonus_awarded, ! $s->leaderboard_hidden, $s->voucher?->code,
                        $fmt($s->started_at), $fmt($s->finished_at), $s->ip,
                    ]);
                }
            });
        });
    }

    private function query(Request $request): Builder
    {
        return GameSession::query()
            ->with(['player', 'pizza'])
            ->when($request->filled('q'), function (Builder $q) use ($request) {
                $term = '%'.trim($request->string('q')).'%';
                $q->where(fn ($w) => $w->where('short_code', 'like', $term)
                    ->orWhereHas('player', fn ($p) => $p->where('name', 'like', $term)->orWhere('mobile', 'like', $term)));
            })
            ->when(in_array($request->query('status'), self::STATUSES, true), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('pizza'), fn ($q) => $q->where('pizza_id', $request->integer('pizza')))
            ->tap(fn ($q) => DateFilter::apply($q, $request, 'game_sessions.created_at'))
            ->orderByDesc('id');
    }
}
