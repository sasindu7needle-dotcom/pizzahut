<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SettingSeeder::class,
            IngredientSeeder::class,
            PizzaSeeder::class,
            AdminUserSeeder::class,
        ]);
    }
}
