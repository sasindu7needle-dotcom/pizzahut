<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use App\Models\Pizza;
use Illuminate\Database\Seeder;

/**
 * Placeholder pizza varieties. Names, photos and recipes are editable in the
 * admin panel — replace with the official Pizza Hut menu names and photos.
 */
class PizzaSeeder extends Seeder
{
    public function run(): void
    {
        // slug => [name, description, [ingredient slug => required count]]
        $pizzas = [
            'pepperoni-delight' => [
                'Pepperoni Delight',
                'Loaded pepperoni with mushrooms, capsicum, juicy tomato and plenty of cheese.',
                ['pepperoni' => 4, 'mushroom' => 3, 'capsicum' => 3, 'tomato' => 3, 'cheese' => 3],
            ],
            'veggie-supreme' => [
                'Veggie Supreme',
                'A garden on a crust — mushrooms, capsicum, onion, olives and jalapeño.',
                ['mushroom' => 3, 'capsicum' => 3, 'onion' => 3, 'olive' => 3, 'jalapeno' => 3],
            ],
            'chicken-bbq' => [
                'Chicken BBQ',
                'Smoky BBQ chicken with onion, capsicum, sweet pineapple and cheese.',
                ['chicken' => 4, 'onion' => 3, 'capsicum' => 3, 'pineapple' => 3, 'cheese' => 3],
            ],
            'margherita' => [
                'Margherita',
                'The classic — tomato, olives and a whole lot of cheese.',
                ['tomato' => 4, 'cheese' => 5, 'olive' => 3],
            ],
        ];

        $ingredientIds = Ingredient::pluck('id', 'slug');
        $order = 0;

        foreach ($pizzas as $slug => [$name, $description, $recipe]) {
            $pizza = Pizza::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'description' => $description,
                    'image_path' => null, // official photo uploaded in admin; until then a procedural pizza is drawn
                    'is_active' => true,
                    'sort_order' => ++$order,
                ],
            );

            $pizza->ingredients()->sync(
                collect($recipe)->mapWithKeys(fn ($count, $ingredientSlug) => [
                    $ingredientIds[$ingredientSlug] => ['required_count' => $count],
                ])->all()
            );
        }
    }
}
