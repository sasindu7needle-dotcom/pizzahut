<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Public, Pizza Hut-branded layout used by every player-facing screen.
 */
class GameLayout extends Component
{
    public function __construct(
        public ?string $title = null,
        public ?string $bodyClass = null,
        // Kiosk idle reset (back to landing after idle_timeout). Off on
        // screens that advance on their own or are not kiosk screens.
        public bool $idle = true,
    ) {}

    public function render(): View
    {
        return view('layouts.game');
    }
}
