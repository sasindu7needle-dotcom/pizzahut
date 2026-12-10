<?php

/*
|--------------------------------------------------------------------------
| Game configuration defaults
|--------------------------------------------------------------------------
| These are the fallback values. Every key below is also seeded into the
| `settings` table and can be overridden from the admin panel. Always read
| them through App\Services\SettingsService (helper: setting('key')).
|
| Format: key => [default, type, group, label]
*/

return [

    'defaults' => [
        // --- Timing -------------------------------------------------------
        'round_duration' => [60, 'int', 'timing', 'Round duration (seconds)'],
        'prepare_seconds' => [5, 'int', 'timing', 'Study-ingredients time (seconds)'],
        'idle_timeout' => [60, 'int', 'timing', 'Kiosk idle reset (seconds)'],
        'bake_seconds' => [6, 'int', 'timing', 'Oven bake duration (seconds)'],

        // --- Scoring ------------------------------------------------------
        'points_correct' => [10, 'int', 'scoring', 'Points per correct topping'],
        'points_wrong' => [5, 'int', 'scoring', 'Points lost per wrong item'],
        'missed_penalty' => [0, 'int', 'scoring', 'Points lost per missed correct topping'],
        'combo_threshold' => [3, 'int', 'scoring', 'Correct catches in a row for combo'],
        'combo_multiplier' => [2, 'int', 'scoring', 'Combo multiplier'],
        'combo_duration' => [5, 'int', 'scoring', 'Combo duration (seconds)'],
        'all_toppings_bonus' => [50, 'int', 'scoring', 'Bonus when every required topping hits its count'],

        // --- Spawning / difficulty ---------------------------------------
        'spawn_min_ms' => [450, 'int', 'spawning', 'Fastest spawn interval (ms)'],
        'spawn_max_ms' => [900, 'int', 'spawning', 'Slowest spawn interval (ms)'],
        'correct_ratio' => [60, 'int', 'spawning', 'Correct items ratio (%)'],
        'final_phase_seconds' => [20, 'int', 'spawning', 'Final "hard" phase length (seconds)'],
        'final_phase_correct_ratio' => [45, 'int', 'spawning', 'Correct ratio in final phase (%)'],
        'fall_speed_min' => [180, 'int', 'spawning', 'Starting fall speed (px/s at 1080p)'],
        'fall_speed_max' => [420, 'int', 'spawning', 'Max fall speed (px/s at 1080p)'],
        'interaction_mode' => ['tap', 'string', 'spawning', 'Interaction mode (tap / drag)'],

        // --- Players / kiosk ---------------------------------------------
        'mobile_regex' => ['^07\d{8}$', 'string', 'players', 'Mobile number pattern'],
        'allow_replay_same_mobile' => [true, 'bool', 'players', 'Allow replay with the same mobile'],
        'max_plays_per_day' => [0, 'int', 'players', 'Max plays per mobile per day (0 = unlimited)'],
        'sound_on' => [true, 'bool', 'players', 'Sounds enabled by default'],
        'leaderboard_size' => [10, 'int', 'players', 'Leaderboard rows'],
        'leaderboard_refresh' => [15, 'int', 'players', 'Big-screen leaderboard refresh (seconds)'],
        'result_qr_enabled' => [true, 'bool', 'players', 'Show a QR code to the public result page'],

        // --- Winner (score cut-off) --------------------------------------
        // A completed round with score >= win_threshold is a WIN: the oven
        // reveal and the result screen show "YOU WIN!" plus the reward.
        'win_enabled' => [true, 'bool', 'winner', 'Show WIN + reward for scores at/above the cut-off'],
        'win_threshold' => [200, 'int', 'winner', 'Winning score cut-off (minimum points)'],
        'win_reward' => ['1 extra pizza slice', 'string', 'winner', 'Winner reward text'],

        // --- Rewards -----------------------------------------------------
        'vouchers_enabled' => [false, 'bool', 'rewards', 'Give voucher codes'],
        'voucher_threshold' => [300, 'int', 'rewards', 'Minimum score for a voucher'],

        // --- Brand assets & links (files replaceable, brand always on) ----
        'logo_path' => ['', 'file', 'brand', 'Pizza Hut logo override'],
        'logo_white_path' => ['', 'file', 'brand', 'Pizza Hut white logo override'],
        'key_visual_path' => ['', 'file', 'brand', 'Campaign key visual override'],
        'game_base_path' => ['', 'file', 'brand', 'Game pizza base (empty pizza photo)'],
        'order_now_url' => ['', 'string', 'brand', 'Official "Order now" URL'],
        'footer_text' => ['© Pizza Hut. All rights reserved.', 'string', 'brand', 'Footer text'],
        'terms_url' => ['#', 'string', 'brand', 'Terms & conditions URL'],
    ],

    // Age group options shown on the registration form.
    'age_groups' => ['Under 12', '12–17', '18–24', '25–34', '35–44', '45+'],

    // Star rating on the result screen: minimum accuracy (%) for 2 and 3 stars.
    'stars' => [2 => 50, 3 => 80],

    // Default required count for a topping on a recipe.
    'default_required_count' => 3,

    // Times are stored in UTC; receipts/admin show them in the booth's timezone.
    'display_timezone' => env('GAME_TIMEZONE', 'Asia/Colombo'),

    // Seeded admin account (set in .env).
    'admin' => [
        'email' => env('ADMIN_EMAIL', 'admin@example.com'),
        'password' => env('ADMIN_PASSWORD'),
    ],
];
