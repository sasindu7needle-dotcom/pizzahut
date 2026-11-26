<?php

namespace App\Services;

/**
 * Authoritative score calculation from a round's event log.
 *
 * The client never sends a score — only what happened:
 *   [{t: ms since round start, ingredient_id, result: "caught"|"missed"}]
 * Whether a catch was correct is decided HERE from the recipe.
 *
 * Rules (all values from settings):
 *  - correct catch:  +points_correct (×combo_multiplier while combo is active)
 *  - wrong catch:    −points_wrong, resets streak and combo
 *  - missed correct: −missed_penalty (streak unaffected)
 *  - every `combo_threshold` correct catches in a row (re)starts the combo for
 *    `combo_duration` seconds; it applies to catches AFTER the triggering one
 *  - +all_toppings_bonus if every recipe topping reached its required count
 *  - score never goes below 0
 *
 * IMPORTANT: resources/js/game/scoring.js mirrors this logic for the live
 * HUD. Keep the two in sync.
 */
class ScoreCalculator
{
    /**
     * @param  array<int, array{t: int, ingredient_id: int, result: string}>  $events
     * @param  array<int, int>  $recipe  ingredient_id => required_count
     * @param  array<string, int>  $rules  points_correct, points_wrong, missed_penalty,
     *                                     combo_threshold, combo_multiplier, combo_duration,
     *                                     all_toppings_bonus
     * @return array{score: int, correct: int, wrong: int, missed: int, best_combo: int,
     *               accuracy: float, bonus: bool, collected: array<int, int>}
     */
    public function calculate(array $events, array $recipe, array $rules): array
    {
        usort($events, fn ($a, $b) => $a['t'] <=> $b['t']);

        $score = 0;
        $correct = $wrong = $missed = 0;
        $streak = $bestStreak = 0;
        $comboUntil = -1;
        $collected = array_fill_keys(array_keys($recipe), 0);

        $threshold = max(1, (int) $rules['combo_threshold']);
        $comboMs = (int) $rules['combo_duration'] * 1000;

        foreach ($events as $event) {
            $t = (int) $event['t'];
            $id = (int) $event['ingredient_id'];
            $isRecipe = array_key_exists($id, $recipe);

            if ($event['result'] === 'missed') {
                if ($isRecipe) {
                    $missed++;
                    $score = max(0, $score - (int) $rules['missed_penalty']);
                }

                continue;
            }

            // caught
            if ($isRecipe) {
                $correct++;
                $collected[$id]++;

                $multiplier = $t <= $comboUntil ? (int) $rules['combo_multiplier'] : 1;
                $score += (int) $rules['points_correct'] * $multiplier;

                $streak++;
                $bestStreak = max($bestStreak, $streak);

                if ($streak % $threshold === 0) {
                    $comboUntil = $t + $comboMs;
                }
            } else {
                $wrong++;
                $score = max(0, $score - (int) $rules['points_wrong']);
                $streak = 0;
                $comboUntil = -1;
            }
        }

        $bonus = $recipe !== [] && collect($recipe)->every(fn ($required, $id) => $collected[$id] >= $required);

        if ($bonus) {
            $score += (int) $rules['all_toppings_bonus'];
        }

        $attempts = $correct + $wrong;

        return [
            'score' => $score,
            'correct' => $correct,
            'wrong' => $wrong,
            'missed' => $missed,
            'best_combo' => $bestStreak,
            'accuracy' => $attempts ? round($correct / $attempts * 100, 2) : 0.0,
            'bonus' => $bonus,
            'collected' => $collected,
        ];
    }

    /** Scoring rules from settings, in the shape calculate() expects. */
    public static function rulesFromSettings(): array
    {
        return [
            'points_correct' => (int) setting('points_correct'),
            'points_wrong' => (int) setting('points_wrong'),
            'missed_penalty' => (int) setting('missed_penalty'),
            'combo_threshold' => (int) setting('combo_threshold'),
            'combo_multiplier' => (int) setting('combo_multiplier'),
            'combo_duration' => (int) setting('combo_duration'),
            'all_toppings_bonus' => (int) setting('all_toppings_bonus'),
        ];
    }
}
