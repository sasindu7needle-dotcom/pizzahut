<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\Pizza;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function __invoke(): View
    {
        return view('pages.landing', [
            'heroPizza' => Pizza::active()->with('ingredients')->first(),
            'orbiting' => Ingredient::active()->toppings()->take(8)->get(),
            'scoring' => [
                'correct' => setting('points_correct'),
                'wrong' => setting('points_wrong'),
                'comboThreshold' => setting('combo_threshold'),
                'comboMultiplier' => setting('combo_multiplier'),
                'bonus' => setting('all_toppings_bonus'),
                'duration' => setting('round_duration'),
            ],
        ]);
    }
}
