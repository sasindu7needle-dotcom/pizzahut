<?php

namespace App\View\Components;

use App\Models\Pizza;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Procedural SVG pizza (crust + swirled sauce + cheese + toppings).
 *
 * Used when no official pizza photo is uploaded, on the landing hero and
 * prepare screen. Positions are deterministic (golden-angle spiral) so the
 * same pizza always looks the same.
 *
 * Usage:
 *   <x-pizza-render :pizza="$pizza" class="w-64" />
 *   <x-pizza-render :pizza="$pizza" :toppings="false" />   (bare sauce base)
 *   <x-pizza-render :pizza="$pizza" :layout="$session->pizza_layout" baked />
 *       (exactly what the player built — positions saved by the game, on the
 *        same realistic empty base as the game board; :real-base="false" to opt out)
 */
class PizzaRender extends Component
{
    /** @var array<int, array{href: string, x: float, y: float, size: float, rot: int}> */
    public array $placed = [];

    public string $uid;

    public string $swirl;

    /** Empty-pizza image (photo or drawn) used when $realBase is on. */
    public string $baseHref = '';

    /** @var array<int, array{x: float, y: float, rx: float, ry: float, rot: int}> */
    public array $cheese = [];

    /** @var array<int, array{x: float, y: float, r: float}> */
    public array $bubbles = [];

    /** @var array<int, array{x: float, y: float, rx: float, ry: float, rot: int, o: float}> */
    public array $blisters = [];

    /** @var array<int, array{x: float, y: float, w: float, rot: int, dark: bool}> */
    public array $herbs = [];

    public function __construct(
        public ?Pizza $pizza = null,
        public bool $toppings = true,
        public bool $baked = false,
        public int $maxToppings = 18,
        public ?array $layout = null,
        public bool $realistic = false,
        public ?bool $realBase = null,
    ) {
        // A pizza the player built (layout given) sits on the same empty
        // base as the game board, unless explicitly turned off.
        $this->realBase ??= $layout !== null;

        $this->uid = 'pz'.Str::random(6);
        if ($this->realBase && ! $realistic) {
            $this->baseHref = game_base_url();
        }
        $this->swirl = $this->buildSwirl();
        $this->cheese = $this->buildCheese();
        $this->bubbles = $this->buildBubbles();

        if ($realistic) {
            $this->blisters = $this->buildBlisters();
            $this->herbs = $this->buildHerbs();
        }

        if ($pizza && $layout !== null) {
            $this->placed = $this->fromLayout($layout);
        } elseif ($pizza && $toppings) {
            $this->placed = $this->layout($pizza->ingredients);
        }
    }

    /**
     * Toppings exactly where the player dropped them. Layout coordinates are
     * normalised to the sauce radius (82 SVG units); a topping is 15% of the
     * pizza width (30 units) at scale 1 — same maths as resources/js/game/Pizza.js.
     */
    private function fromLayout(array $layout): array
    {
        $icons = $this->pizza->ingredients->pluck('icon_url', 'id');
        $placed = [];

        foreach ($layout as $t) {
            $href = $icons[$t['ingredient_id'] ?? 0] ?? null;
            if (! $href) {
                continue;
            }

            $size = 30 * (float) ($t['scale'] ?? 1);
            $placed[] = [
                'href' => $href,
                'x' => round(100 + (float) $t['x'] * 82 - $size / 2, 2),
                'y' => round(100 + (float) $t['y'] * 82 - $size / 2, 2),
                'size' => round($size, 2),
                'rot' => (int) ($t['rot'] ?? 0),
            ];
        }

        return $placed;
    }

    /**
     * Spread each recipe ingredient (by its required count) across the
     * sauce using a golden-angle spiral, interleaving ingredient types.
     */
    private function layout(Collection $ingredients): array
    {
        $queue = [];
        $counts = $ingredients->mapWithKeys(fn ($i) => [$i->id => (int) ($i->pivot->required_count ?? 3)])->all();

        // Round-robin so the same topping isn't clustered together.
        while (count($queue) < $this->maxToppings && array_sum($counts) > 0) {
            foreach ($ingredients as $ingredient) {
                if ($counts[$ingredient->id] > 0 && count($queue) < $this->maxToppings) {
                    $queue[] = $ingredient;
                    $counts[$ingredient->id]--;
                }
            }
        }

        $n = max(count($queue), 1);
        $seed = crc32((string) ($this->pizza?->slug ?? 'pizza'));

        if ($this->realistic) {
            // Real pizzas are topped by hand: scatter types instead of banding them.
            mt_srand($seed);
            shuffle($queue);
            mt_srand();
        }
        $golden = deg2rad(137.508);
        $placed = [];

        foreach ($queue as $i => $ingredient) {
            $r = ($this->realistic ? 56 : 64) * sqrt(($i + 0.6) / $n);   // within the sauce
            $theta = $i * $golden + ($seed % 360) * M_PI / 180;
            $size = 30;

            $placed[] = [
                'href' => $ingredient->icon_url,
                'x' => round(100 + $r * cos($theta) - $size / 2, 2),
                'y' => round(100 + $r * sin($theta) - $size / 2, 2),
                'size' => $size,
                'rot' => (($seed >> ($i % 24)) + $i * 47) % 360,
            ];
        }

        return $placed;
    }

    /** Archimedean spiral path for the tomato-sauce swirl. */
    private function buildSwirl(): string
    {
        $points = [];
        for ($t = 0; $t <= 6 * M_PI; $t += 0.25) {
            $r = 3.9 * $t;
            $points[] = round(100 + $r * cos($t), 1).' '.round(100 + $r * sin($t), 1);
        }

        return 'M'.implode(' L', $points);
    }

    /** Soft melted-cheese patches. */
    private function buildCheese(): array
    {
        $patches = [];
        for ($i = 0; $i < 9; $i++) {
            $a = $i * 2.4;
            $r = 18 + ($i * 37 % 50);
            $patches[] = [
                'x' => round(100 + $r * cos($a), 1),
                'y' => round(100 + $r * sin($a), 1),
                'rx' => 14 + ($i * 7 % 9),
                'ry' => 10 + ($i * 5 % 7),
                'rot' => $i * 41 % 180,
            ];
        }

        return $patches;
    }

    /** Bubbling, browned cheese spots on the baked pizza. */
    private function buildBubbles(): array
    {
        $bubbles = [];
        for ($i = 0; $i < 14; $i++) {
            $a = $i * 2.39996;
            $r = 70 * sqrt(($i + 0.5) / 14);
            $bubbles[] = [
                'x' => round(100 + $r * cos($a), 1),
                'y' => round(100 + $r * sin($a), 1),
                'r' => 2 + ($i * 3 % 4),
            ];
        }

        return $bubbles;
    }

    /** Browned, toasted spots on the melted cheese (realistic mode). */
    private function buildBlisters(): array
    {
        $out = [];
        for ($i = 0; $i < 34; $i++) {
            $a = $i * 2.39996 + 0.7;
            $r = 72 * sqrt(($i + 0.4) / 34);
            $out[] = [
                'x' => round(100 + $r * cos($a), 1),
                'y' => round(100 + $r * sin($a), 1),
                'rx' => round(2.2 + ($i * 7 % 5) * 0.9, 1),
                'ry' => round(1.6 + ($i * 3 % 4) * 0.7, 1),
                'rot' => $i * 53 % 180,
                'o' => round(0.45 + ($i * 13 % 5) * 0.1, 2),
            ];
        }

        return $out;
    }

    /** Dried oregano flecks scattered over the cheese (realistic mode). */
    private function buildHerbs(): array
    {
        $out = [];
        for ($i = 0; $i < 70; $i++) {
            $a = $i * 2.39996 + 1.9;
            $r = 74 * sqrt(($i + 0.3) / 70);
            $out[] = [
                'x' => round(100 + $r * cos($a), 1),
                'y' => round(100 + $r * sin($a), 1),
                'w' => round(0.8 + ($i * 7 % 4) * 0.35, 2),
                'rot' => $i * 67 % 180,
                'dark' => $i % 3 === 0,
            ];
        }

        return $out;
    }

    public function render(): View
    {
        return view($this->realistic ? 'components.pizza-render-real' : 'components.pizza-render');
    }
}
