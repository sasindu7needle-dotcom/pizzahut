<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Services\SettingsService;
use Illuminate\Database\Seeder;

/**
 * Copies every default from config/game.php into the settings table so the
 * admin panel can edit them. Existing values are left untouched.
 */
class SettingSeeder extends Seeder
{
    public function run(SettingsService $settings): void
    {
        foreach (config('game.defaults') as $key => [$default, $type, $group, $label]) {
            Setting::firstOrCreate(
                ['key' => $key],
                [
                    'value' => $settings->serialize($default, $type),
                    'type' => $type,
                    'group' => $group,
                    'label' => $label,
                ],
            );
        }

        $settings->flush();
    }
}
