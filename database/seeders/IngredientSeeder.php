<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use Illuminate\Database\Seeder;

/**
 * 10 real toppings + 6 distractors. SVG art lives in
 * public/assets/ingredients/{slug}.svg (admin can upload PNG/WebP later).
 */
class IngredientSeeder extends Seeder
{
    public function run(): void
    {
        $toppings = [
            ['Pepperoni', '#C8102E'],
            ['Mushroom', '#D9C7A7'],
            ['Capsicum', '#3DAE2B'],
            ['Tomato', '#E8382F'],
            ['Cheese', '#F6C945'],
            ['Olive', '#2B2B2B'],
            ['Onion', '#B66BB5'],
            ['Chicken', '#D9A066'],
            ['Jalapeño', '#4C9A2A'],
            ['Pineapple', '#F7D046'],
        ];

        $distractors = [
            ['Chocolate', '#5A3A22'],
            ['Ice Cube', '#9AD9F5'],
            ['Fish Bone', '#E6E6E6'],
            ['Sock', '#4A6CF7'],
            ['Candy', '#FF5FA2'],
            ['Rubber Duck', '#FFD400'],
        ];

        $order = 0;

        foreach ([[$toppings, false], [$distractors, true]] as [$items, $isDistractor]) {
            foreach ($items as [$name, $color]) {
                $slug = str($name)->ascii()->slug()->toString();

                Ingredient::updateOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => $name,
                        'icon_path' => "assets/ingredients/{$slug}.svg",
                        'is_distractor' => $isDistractor,
                        'color' => $color,
                        'is_active' => true,
                        'sort_order' => ++$order,
                    ],
                );
            }
        }
    }
}
