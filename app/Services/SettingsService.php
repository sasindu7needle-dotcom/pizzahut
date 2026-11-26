<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Single source of truth for game settings.
 *
 * Resolution order: settings table (admin) -> config/game.php defaults.
 * The whole table is cached forever and flushed on every write.
 */
class SettingsService
{
    private const CACHE_KEY = 'game_settings.all';

    /** @var array<string, mixed>|null in-request memo */
    private ?array $loaded = null;

    public function get(string $key, mixed $fallback = null): mixed
    {
        $all = $this->all();

        if (array_key_exists($key, $all)) {
            return $all[$key];
        }

        $default = config("game.defaults.$key");

        return $default !== null ? $default[0] : $fallback;
    }

    /**
     * Every setting as key => typed value (DB values override defaults).
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }

        $values = [];
        foreach (config('game.defaults', []) as $key => [$default]) {
            $values[$key] = $default;
        }

        foreach ($this->fromDatabase() as $key => [$value, $type]) {
            $values[$key] = $this->cast($value, $type);
        }

        return $this->loaded = $values;
    }

    public function set(string $key, mixed $value): void
    {
        $default = config("game.defaults.$key");
        $type = $default[1] ?? 'string';

        Setting::updateOrCreate(
            ['key' => $key],
            [
                'value' => $this->serialize($value, $type),
                'type' => $type,
                'group' => $default[2] ?? 'general',
                'label' => $default[3] ?? $key,
            ],
        );

        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->loaded = null;
    }

    /** @return array<string, array{0: ?string, 1: string}> */
    private function fromDatabase(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, function () {
                if (! Schema::hasTable('settings')) {
                    return [];
                }

                return Setting::query()
                    ->get(['key', 'value', 'type'])
                    ->mapWithKeys(fn (Setting $s) => [$s->key => [$s->value, $s->type]])
                    ->all();
            });
        } catch (Throwable) {
            // DB not reachable yet (fresh install / build step) -> defaults only.
            return [];
        }
    }

    private function cast(?string $value, string $type): mixed
    {
        return match ($type) {
            'int' => (int) $value,
            'bool' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode((string) $value, true),
            default => (string) $value,
        };
    }

    public function serialize(mixed $value, string $type): string
    {
        return match ($type) {
            'bool' => $value ? '1' : '0',
            'json' => json_encode($value),
            default => (string) $value,
        };
    }
}
