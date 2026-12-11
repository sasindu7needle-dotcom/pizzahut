<?php

namespace App\Console\Commands;

use App\Models\Ingredient;
use App\Support\Uploads;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * One-off: scale down ingredient icons uploaded before uploads were resized
 * automatically. Large sprites make the round stutter on kiosk/phone hardware.
 */
class ShrinkIngredientIcons extends Command
{
    protected $signature = 'ingredients:shrink-icons {--max=320 : Longest side in pixels}';

    protected $description = 'Scale uploaded ingredient icons down so gameplay stays smooth';

    public function handle(): int
    {
        $max = max(64, (int) $this->option('max'));
        $done = 0;

        foreach (Ingredient::whereNotNull('icon_path')->get() as $ingredient) {
            if (! Str::startsWith($ingredient->icon_path, 'uploads/')) {
                continue;
            }

            $path = Storage::disk('public')->path($ingredient->icon_path);
            if (! is_file($path)) {
                continue;
            }

            $before = filesize($path);
            if (Uploads::shrink($path, $max)) {
                clearstatcache(true, $path);
                $done++;
                $this->line(sprintf('%-20s %6d KB -> %4d KB', $ingredient->name, $before / 1024, filesize($path) / 1024));
            }
        }

        $this->info("Resized {$done} icon(s).");

        return self::SUCCESS;
    }
}
