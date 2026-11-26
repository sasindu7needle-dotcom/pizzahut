<?php

namespace App\Services;

use App\Models\GameSession;
use App\Models\Ingredient;

/**
 * Turns a finished session's validated event log into receipt lines:
 * toppings collected (vs. the recipe) and wrong items caught.
 *
 * Everything is derived from the server-stored events, never from
 * anything the browser claims.
 */
class ReceiptBuilder
{
    /**
     * @return array{
     *     toppings: array<int, array{ingredient: Ingredient, count: int, required: int, done: bool}>,
     *     wrong: array<int, array{ingredient: Ingredient, count: int}>,
     *     wrong_total: int,
     *     points_correct: int,
     *     points_wrong: int,
     *     bonus_points: int,
     * }
     */
    public function build(GameSession $session): array
    {
        $session->loadMissing('pizza.ingredients');

        $caught = collect($session->events ?? [])
            ->where('result', 'caught')
            ->countBy(fn ($e) => (int) $e['ingredient_id']);

        $toppings = $session->pizza->ingredients->map(fn (Ingredient $i) => [
            'ingredient' => $i,
            'count' => $caught[$i->id] ?? 0,
            'required' => (int) $i->pivot->required_count,
            'done' => ($caught[$i->id] ?? 0) >= (int) $i->pivot->required_count,
        ])->values()->all();

        $recipeIds = $session->pizza->ingredients->pluck('id')->all();
        $wrongCounts = $caught->except($recipeIds);
        $wrongIngredients = Ingredient::whereIn('id', $wrongCounts->keys())->get()->keyBy('id');

        $wrong = $wrongCounts
            ->map(fn ($count, $id) => ['ingredient' => $wrongIngredients[$id] ?? null, 'count' => $count])
            ->filter(fn ($row) => $row['ingredient'] !== null)
            ->sortByDesc('count')
            ->values()
            ->all();

        return [
            'toppings' => $toppings,
            'wrong' => $wrong,
            'wrong_total' => (int) $wrongCounts->sum(),
            'points_correct' => (int) setting('points_correct'),
            'points_wrong' => (int) setting('points_wrong'),
            'bonus_points' => $session->bonus_awarded ? (int) setting('all_toppings_bonus') : 0,
        ];
    }
}
