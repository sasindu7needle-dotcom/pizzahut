<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GameSession;
use App\Models\Player;
use App\Support\Csv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PlayerController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.players.index', [
            'players' => $this->query($request)->paginate(25)->withQueryString(),
            'filters' => $request->only('q', 'from', 'to', 'marketing'),
        ]);
    }

    public function show(Player $player): View
    {
        return view('admin.players.show', [
            'player' => $player,
            'sessions' => $player->gameSessions()->with(['pizza', 'voucher'])->latest('id')->get(),
        ]);
    }

    /** Remove a player and all their games (e.g. on a data-deletion request). */
    public function destroy(Player $player): RedirectResponse
    {
        $name = $player->name;
        $player->delete();   // sessions cascade; vouchers are released (nullOnDelete)

        return redirect()->route('admin.players.index')->with('status', "{$name} and their games were deleted.");
    }

    public function export(Request $request): StreamedResponse
    {
        $tz = config('game.display_timezone');

        return Csv::download('players-'.now($tz)->format('Ymd-His').'.csv', [
            'ID', 'Name', 'Mobile', 'Email', 'Age group', 'City', 'Terms consent', 'Marketing consent',
            'Games played', 'Best score', 'Last played', 'Registered',
        ], function (callable $write) use ($request, $tz) {
            $this->query($request)->chunk(500, function ($players) use ($write, $tz) {
                foreach ($players as $p) {
                    $write([
                        $p->id, $p->name, $p->mobile, $p->email, $p->age_group, $p->city,
                        $p->consent_terms, $p->consent_marketing, $p->games_count, $p->best_score ?? '',
                        $p->last_played ? Carbon::parse($p->last_played)->timezone($tz)->format('Y-m-d H:i') : '',
                        $p->created_at->timezone($tz)->format('Y-m-d H:i'),
                    ]);
                }
            });
        });
    }

    private function query(Request $request): Builder
    {
        $completed = fn ($q) => $q->whereIn('status', [GameSession::STATUS_FINISHED, GameSession::STATUS_BAKED]);

        return Player::query()
            ->withCount(['gameSessions as games_count' => $completed])
            ->withMax(['gameSessions as best_score' => $completed], 'score')
            ->withMax('gameSessions as last_played', 'finished_at')
            ->when($request->filled('q'), function (Builder $q) use ($request) {
                $term = '%'.trim($request->string('q')).'%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('mobile', 'like', $term)
                    ->orWhere('email', 'like', $term)->orWhere('city', 'like', $term));
            })
            ->when($request->filled('marketing'), fn ($q) => $q->where('consent_marketing', $request->boolean('marketing')))
            ->tap(fn ($q) => DateFilter::apply($q, $request, 'players.created_at'))
            ->orderByDesc('players.id');
    }
}
