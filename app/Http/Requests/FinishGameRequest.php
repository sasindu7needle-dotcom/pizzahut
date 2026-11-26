<?php

namespace App\Http\Requests;

use App\Models\GameSession;
use App\Services\GameRoundService;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Shape validation for the round result. Game-rule validation (timing,
 * plausibility, scoring) happens in GameRoundService.
 */
class FinishGameRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $session = $this->route('session');
        $duration = $session instanceof GameSession
            ? GameRoundService::durationFor($session)
            : GameRoundService::currentDuration();
        $maxT = ($duration + 2) * 1000;

        return [
            'events' => ['present', 'array', 'max:1000'],
            'events.*.t' => ['required', 'integer', 'min:0', "max:{$maxT}"],
            'events.*.ingredient_id' => ['required', 'integer'],
            'events.*.result' => ['required', 'in:caught,missed'],

            'layout' => ['nullable', 'array', 'max:300'],
            'layout.*.ingredient_id' => ['required', 'integer'],
            'layout.*.x' => ['required', 'numeric', 'between:-1.5,1.5'],
            'layout.*.y' => ['required', 'numeric', 'between:-1.5,1.5'],
            'layout.*.rot' => ['nullable', 'numeric'],
            'layout.*.scale' => ['nullable', 'numeric'],
        ];
    }

    /** @return array<int, array{t: int, ingredient_id: int, result: string}> */
    public function events(): array
    {
        return collect($this->validated('events'))
            ->map(fn ($e) => [
                't' => (int) $e['t'],
                'ingredient_id' => (int) $e['ingredient_id'],
                'result' => $e['result'],
            ])->all();
    }

    public function layout(): array
    {
        return $this->validated('layout') ?? [];
    }
}
