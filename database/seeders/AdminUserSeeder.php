<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Creates the admin account from ADMIN_EMAIL / ADMIN_PASSWORD in .env.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('game.admin.email');
        $password = config('game.admin.password');

        if (blank($password)) {
            throw new RuntimeException('Set ADMIN_PASSWORD in .env before seeding.');
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Pizza Hut Admin',
                'password' => $password, // hashed by the model cast
                'is_admin' => true,
                'email_verified_at' => now(),
            ],
        );
    }
}
