<?php

use App\Services\SettingsService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

if (! function_exists('setting')) {
    /** Read a game setting (admin value or config/game.php default). */
    function setting(string $key, mixed $fallback = null): mixed
    {
        return app(SettingsService::class)->get($key, $fallback);
    }
}

if (! function_exists('media_url')) {
    /**
     * Resolve a stored media path to a URL.
     *  - "uploads/..." -> admin upload on the public storage disk
     *  - "http(s)://..." -> as-is
     *  - anything else -> file shipped in public/
     */
    function media_url(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        if (Str::startsWith($path, 'uploads/')) {
            return Storage::disk('public')->url($path);
        }

        return asset($path);
    }
}

if (! function_exists('game_base_url')) {
    /**
     * The empty pizza (crust + sauce) the player builds on: the official
     * photo when supplied (brand_asset 'game_base'), else the realistic
     * drawn base as a data URI. Used by the game board and every screen
     * that shows the built pizza, so they all match.
     */
    function game_base_url(): string
    {
        if ($photo = brand_asset('game_base')) {
            return $photo;
        }

        static $drawn = null;

        return $drawn ??= 'data:image/svg+xml;base64,'.base64_encode(view('components.pizza-base-real')->render());
    }
}

if (! function_exists('brand_asset')) {
    /**
     * URL of an official brand asset, or null when it has not been supplied
     * yet (callers then render a labelled placeholder — never a fake logo).
     *
     * @param  string  $key  logo | logo_white | roof_icon | favicon | key_visual | og_image | game_base
     */
    function brand_asset(string $key): ?string
    {
        // 1) Admin-uploaded replacement (newer official version).
        $override = match ($key) {
            'logo' => setting('logo_path'),
            'logo_white' => setting('logo_white_path'),
            'key_visual' => setting('key_visual_path'),
            'game_base' => setting('game_base_path'),
            default => null,
        };

        if (filled($override) && Storage::disk('public')->exists($override)) {
            return media_url($override);
        }

        // 2) File shipped in public/assets/brand/.
        $path = config("brand.assets.$key");

        if ($path && is_file(public_path($path))) {
            return asset($path).'?v='.filemtime(public_path($path));
        }

        return null;
    }
}

if (! function_exists('brand_color_vars')) {
    /**
     * CSS custom properties for the brand palette as "R G B" channels so
     * Tailwind can apply opacity: rgb(var(--brand-red) / <alpha-value>).
     */
    function brand_color_vars(): string
    {
        $css = '';

        foreach (config('brand.colors', []) as $name => $hex) {
            $hex = ltrim($hex, '#');
            if (strlen($hex) === 3) {
                $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
            }
            [$r, $g, $b] = sscanf($hex, '%02x%02x%02x');
            $css .= "--brand-{$name}: {$r} {$g} {$b}; --brand-{$name}-hex: #{$hex}; ";
        }

        return $css;
    }
}
