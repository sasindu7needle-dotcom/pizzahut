<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GameSession;
use App\Models\Pizza;
use App\Models\Player;
use App\Models\Voucher;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $tz = config('game.display_timezone');
        $completed = GameSession::completed();
        $today = GameSession::completed()->today();

        // Plays per hour today (booth time).
        $hours = array_fill(0, 24, 0);
        GameSession::completed()->today()->pluck('finished_at')
            ->each(function (Carbon $at) use (&$hours, $tz) {
                $hours[(int) $at->copy()->timezone($tz)->format('G')]++;
            });

        // Plays per day, last 14 days (booth time).
        $start = now($tz)->subDays(13)->startOfDay();
        $days = [];
        for ($d = 0; $d < 14; $d++) {
            $days[$start->copy()->addDays($d)->format('Y-m-d')] = 0;
        }
        GameSession::completed()->where('finished_at', '>=', $start->copy()->utc())->pluck('finished_at')
            ->each(function (Carbon $at) use (&$days, $tz) {
                $key = $at->copy()->timezone($tz)->format('Y-m-d');
                if (isset($days[$key])) {
                    $days[$key]++;
                }
            });

        return view('admin.dashboard', [
            'stats' => [
                'players' => Player::count(),
                'playersToday' => Player::whereBetween('created_at', GameSession::todayRange())->count(),
                'gamesToday' => (clone $today)->count(),
                'gamesTotal' => (clone $completed)->count(),
                'avgToday' => (int) round((clone $today)->avg('score') ?? 0),
                'avgAll' => (int) round((clone $completed)->avg('score') ?? 0),
                'topToday' => (int) ((clone $today)->max('score') ?? 0),
                'topAll' => (int) ((clone $completed)->max('score') ?? 0),
                'abandoned' => GameSession::where('status', GameSession::STATUS_STARTED)->today('started_at')->count(),
                'vouchersLeft' => Voucher::available()->count(),
                'vouchersGiven' => Voucher::whereNotNull('game_session_id')->count(),
            ],
            'hourly' => [
                'labels' => array_map(fn ($h) => sprintf('%02d', $h), array_keys($hours)),
                'values' => array_values($hours),
            ],
            'daily' => [
                'labels' => array_map(fn ($d) => Carbon::parse($d)->format('d M'), array_keys($days)),
                'values' => array_values($days),
            ],
            'pizzas' => Pizza::withCount(['gameSessions as plays' => fn ($q) => $q->completed()])
                ->orderByDesc('plays')->get(),
            'recent' => GameSession::completed()->with(['player', 'pizza'])->latest('finished_at')->take(8)->get(),
        ]);
    }
}
