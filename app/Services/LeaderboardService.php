<?php

namespace App\Services;

use App\Models\GameSession;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Leaderboards and ranks.
 *
 * One row per player (their best score) so a single player replaying all
 * day can't fill the board. Ties: earlier finish ranks higher in the list;
 * the player's "rank" number counts only players with a strictly higher
 * best score, so tied players share a rank.
 */
class LeaderboardService
{
    public const TODAY = 'today';
    public const ALL = 'all';

    /** @return Collection<int, GameSession> best session per player, ranked */
    public function top(string $period = self::TODAY, ?int $limit = null): Collection
    {
        $limit ??= (int) setting('leaderboard_size');

        $ranked = $this->scope($period)
            ->select('game_sessions.*')
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY player_id ORDER BY score DESC, finished_at ASC, id ASC) AS player_row');

        return GameSession::query()
            ->fromSub($ranked, 'game_sessions')
            ->where('player_row', 1)
            ->orderByDesc('score')
            ->orderBy('finished_at')
            ->orderBy('id')
            ->limit(max(1, $limit))
            ->with(['player', 'pizza'])
            ->get()
            ->values()
            ->tap(function (Collection $rows) {
                // Competition ranking (1, 2, 2, 4…) so list positions always
                // match rank(): tied scores share a position.
                $previous = null;
                $rows->each(function (GameSession $session, int $i) use (&$previous) {
                    $position = $previous && $previous->score === $session->score ? $previous->position : $i + 1;
                    $session->setAttribute('position', $position);
                    $previous = $session;
                });
            });
    }

    /** 1-based rank of this session's score among players in the period. */
    public function rank(GameSession $session, string $period = self::TODAY): int
    {
        return $this->scope($period)
            ->where('player_id', '!=', $session->player_id)
            ->where('score', '>', $session->score)
            ->distinct()
            ->count('player_id') + 1;
    }

    /** Number of players on the board for the period. */
    public function playerCount(string $period = self::TODAY): int
    {
        return $this->scope($period)->distinct()->count('player_id');
    }

    /** 1–3 stars by accuracy (thresholds in config/game.php "stars"). */
    public function stars(GameSession $session): int
    {
        $accuracy = (float) $session->accuracy;
        $thresholds = config('game.stars', [2 => 50, 3 => 80]);

        return match (true) {
            $accuracy >= ($thresholds[3] ?? 80) => 3,
            $accuracy >= ($thresholds[2] ?? 50) => 2,
            default => 1,
        };
    }

    /** Leaderboard rows for JSON / big screen (public-safe fields only). */
    public function rows(string $period = self::TODAY, ?int $limit = null): array
    {
        return $this->top($period, $limit)->map(fn (GameSession $s) => [
            'position' => $s->position,
            'name' => $s->player->display_name,
            'mobile' => $s->player->masked_mobile,
            'score' => $s->score,
            'pizza' => $s->pizza?->name,
            'accuracy' => (float) $s->accuracy,
            'key' => $s->uuid,
        ])->all();
    }

    public static function normalisePeriod(?string $period): string
    {
        return $period === self::ALL ? self::ALL : self::TODAY;
    }

    private function scope(string $period): Builder
    {
        return GameSession::query()
            ->onLeaderboard()
            ->when($period === self::TODAY, fn (Builder $q) => $q->today());
    }
}
