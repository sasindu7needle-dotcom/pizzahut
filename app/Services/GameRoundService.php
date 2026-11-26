<?php

namespace App\Services;

use App\Exceptions\GameRejectedException;
use App\Models\GameSession;
use App\Models\Ingredient;
use Illuminate\Support\Facades\DB;

/**
 * Server side of a round: start (timestamp + spawn config) and finish
 * (timing checks, event-log validation, authoritative scoring, layout).
 */
class GameRoundService
{
    /** Allowed timing window around the round duration (seconds). */
    public const EARLY_TOLERANCE = 2;
    public const LATE_TOLERANCE = 10;

    public function __construct(private ScoreCalculator $calculator) {}

    /**
     * Mark the round as started and return everything the client needs.
     */
    public function start(GameSession $session): array
    {
        return DB::transaction(function () use ($session) {
            $session = GameSession::whereKey($session->id)->lockForUpdate()->firstOrFail();

            if ($session->status !== GameSession::STATUS_REGISTERED) {
                throw new GameRejectedException('This round has already been played.', 409);
            }

            if (! $session->pizza_id) {
                throw new GameRejectedException('Choose a pizza first.', 409);
            }

            $session->update([
                'status' => GameSession::STATUS_STARTED,
                'started_at' => now(),
                'round_duration' => self::currentDuration(),
            ]);

            return [
                'server_time' => now()->getTimestampMs(),
                'config' => $this->clientConfig($session),
            ];
        });
    }

    /**
     * Validate and store the round result. Never trusts a client score.
     *
     * @param  array<int, array{t: int, ingredient_id: int, result: string}>  $events
     * @param  array<int, array{ingredient_id: int, x: float, y: float, rot?: float, scale?: float}>  $layout
     */
    public function finish(GameSession $session, array $events, array $layout): GameSession
    {
        return DB::transaction(function () use ($session, $events, $layout) {
            $session = GameSession::whereKey($session->id)->lockForUpdate()->with('pizza.ingredients')->firstOrFail();

            // One finish per session.
            if ($session->status !== GameSession::STATUS_STARTED) {
                throw new GameRejectedException('This round has already been submitted.', 409);
            }

            // Timing window.
            $duration = self::durationFor($session);
            $elapsed = $session->started_at->diffInMilliseconds(now(), true) / 1000;

            if ($elapsed < $duration - self::EARLY_TOLERANCE) {
                throw new GameRejectedException('Round submitted too early.');
            }

            if ($elapsed > $duration + self::LATE_TOLERANCE) {
                throw new GameRejectedException('Round submitted too late.');
            }

            // Event log sanity.
            $knownIds = Ingredient::pluck('id')->all();
            $maxSpawns = $this->maxSpawns($duration);
            $caught = 0;

            foreach ($events as $event) {
                if (! in_array((int) $event['ingredient_id'], $knownIds, true)) {
                    throw new GameRejectedException('Unknown item in event log.');
                }
                if ($event['result'] === 'caught') {
                    $caught++;
                }
            }

            if (count($events) > $maxSpawns || $caught > $maxSpawns) {
                throw new GameRejectedException('Event log is not plausible.');
            }

            $recipe = $session->pizza->ingredients
                ->mapWithKeys(fn ($i) => [$i->id => (int) $i->pivot->required_count])
                ->all();

            $rules = ScoreCalculator::rulesFromSettings();
            $result = $this->calculator->calculate($events, $recipe, $rules);

            if ($result['score'] > $this->maxPossibleScore($rules, $maxSpawns)) {
                throw new GameRejectedException('Score is not plausible.');
            }

            $session->update([
                'status' => GameSession::STATUS_FINISHED,
                'finished_at' => now(),
                'score' => $result['score'],
                'correct_count' => $result['correct'],
                'wrong_count' => $result['wrong'],
                'missed_count' => $result['missed'],
                'best_combo' => $result['best_combo'],
                'accuracy' => $result['accuracy'],
                'bonus_awarded' => $result['bonus'],
                'events' => array_values($events),
                'pizza_layout' => $this->sanitizeLayout($layout, $result['collected']),
            ]);

            return $session;
        });
    }

    /** The admin-configured round length (seconds), clamped to a sane range. */
    public static function currentDuration(): int
    {
        return max(10, min(600, (int) setting('round_duration')));
    }

    /** Round length for a session: its start-time snapshot, else the current setting. */
    public static function durationFor(GameSession $session): int
    {
        return $session->round_duration ?: self::currentDuration();
    }

    /** Upper bound of items that can spawn in one round. */
    public function maxSpawns(?int $duration = null): int
    {
        $duration ??= self::currentDuration();
        $minInterval = max(100, (int) setting('spawn_min_ms'));

        return (int) ceil($duration * 1000 / $minInterval) + 5;
    }

    private function maxPossibleScore(array $rules, int $maxSpawns): int
    {
        return $maxSpawns * $rules['points_correct'] * max(1, $rules['combo_multiplier'])
            + $rules['all_toppings_bonus'];
    }

    /**
     * Keep only placements of correctly caught toppings (never more than
     * were actually caught), clamped to the pizza.
     *
     * @param  array<int, int>  $collected  ingredient_id => caught count
     */
    private function sanitizeLayout(array $layout, array $collected): array
    {
        $remaining = $collected;
        $clean = [];

        foreach ($layout as $item) {
            $id = (int) ($item['ingredient_id'] ?? 0);

            if (($remaining[$id] ?? 0) < 1) {
                continue;
            }
            $remaining[$id]--;

            $x = (float) $item['x'];
            $y = (float) $item['y'];
            $len = sqrt($x * $x + $y * $y);
            if ($len > 1) {                       // keep on the sauce
                $x /= $len;
                $y /= $len;
            }

            $clean[] = [
                'ingredient_id' => $id,
                'x' => round($x, 4),
                'y' => round($y, 4),
                'rot' => (int) round(fmod((float) ($item['rot'] ?? 0), 360)),
                'scale' => round(min(1.4, max(0.6, (float) ($item['scale'] ?? 1))), 2),
            ];
        }

        return $clean;
    }

    /** Spawn/scoring configuration sent to the game client. */
    public function clientConfig(GameSession $session): array
    {
        $session->loadMissing('pizza.ingredients');

        $map = fn (Ingredient $i) => [
            'id' => $i->id,
            'name' => $i->name,
            'icon' => $i->icon_url,
            'color' => $i->color,
        ];

        return [
            'duration' => $duration = self::durationFor($session),
            'maxWallSeconds' => $duration + self::LATE_TOLERANCE - 2,
            'interaction' => setting('interaction_mode') === 'drag' ? 'drag' : 'tap',
            'spawn' => [
                'minMs' => (int) setting('spawn_min_ms'),
                'maxMs' => (int) setting('spawn_max_ms'),
                'correctRatio' => (int) setting('correct_ratio') / 100,
                'finalPhaseSeconds' => min((int) setting('final_phase_seconds'), max(0, $duration - 5)),
                'finalPhaseCorrectRatio' => (int) setting('final_phase_correct_ratio') / 100,
                'speedMin' => (int) setting('fall_speed_min'),
                'speedMax' => (int) setting('fall_speed_max'),
                'maxSpawns' => $this->maxSpawns($duration),
            ],
            'rules' => ScoreCalculator::rulesFromSettings(),
            'recipe' => $session->pizza->ingredients->map(fn ($i) => $map($i) + [
                'required' => (int) $i->pivot->required_count,
            ])->values(),
            'distractors' => Ingredient::active()->distractors()->get()->map($map)->values(),
        ];
    }
}
