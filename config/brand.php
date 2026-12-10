<?php

/*
|--------------------------------------------------------------------------
| Pizza Hut brand configuration
|--------------------------------------------------------------------------
| Branding is mandatory and always on. The values here are the code-level
| defaults; logo / key-visual FILES can be replaced from the admin panel
| (settings table, group "brand"), but the brand itself cannot be disabled.
|
| Official assets live in public/assets/brand/. Never download or redraw
| the logo — when a file is missing, a labelled placeholder box is shown.
*/

return [

    'name' => 'Pizza Hut',
    'campaign_title' => 'Digital Game',
    'tagline' => 'Play. Choose. Top it!',
    'page_title' => 'Pizza Hut | Digital Game',

    /*
    | Brand colours (hex). Converted to CSS variables in the layout and
    | consumed by Tailwind as brand-red, brand-red-dark, brand-black, etc.
    */
    'colors' => [
        // TODO: replace with official Pizza Hut brand guideline values
        'red' => '#E31837',
        // TODO: replace with official Pizza Hut brand guideline values
        'red-dark' => '#A50F25',
        // TODO: replace with official Pizza Hut brand guideline values
        'black' => '#111111',
        // TODO: replace with official Pizza Hut brand guideline values
        'white' => '#FFFFFF',
        // TODO: replace with official Pizza Hut brand guideline values
        'gold' => '#F6B425',
    ],

    /*
    | Official brand asset files (relative to public/). If a file does not
    | exist, the <x-brand-logo> component renders a placeholder box of the
    | same size instead of a fake logo.
    */
    'assets' => [
        'logo' => 'assets/brand/pizzahut-logo.png',
        'logo_white' => 'assets/brand/pizzahut-logo-white.png',
        'roof_icon' => 'assets/brand/pizzahut-roof-icon.svg',
        'favicon' => 'assets/brand/favicon.png',
        'key_visual' => 'assets/brand/key-visual.jpg',
        // Empty pizza (crust + sauce, top-down, transparent PNG) under the
        // falling toppings. Missing -> realistic drawn base is used instead.
        'game_base' => 'assets/pizzas/game-base.png',
        'og_image' => 'assets/brand/og-image.jpg',
    ],

    /*
    | Logo minimum sizes (px) — keep in line with the brand guidelines.
    | Clear space is expressed as a fraction of the logo height.
    */
    'logo' => [
        'min_width' => 96,
        'clear_space' => 0.25,
    ],

    /*
    | Typography. If the brand kit supplies the official typeface, drop the
    | files in public/assets/brand/fonts/ and fill in 'local_files'; they
    | will be loaded via @font-face and take precedence over Google Fonts.
    */
    'fonts' => [
        'display' => 'Bangers',
        'body' => 'Poppins',
        // Bangers + Poppins are self-hosted via @fontsource (see resources/css/app.css).
        // Set a Google Fonts URL here only if you switch to a font that is not bundled.
        'google_fonts_url' => null,
        // e.g. ['family' => 'PizzaHutFont', 'src' => 'assets/brand/fonts/ph-bold.woff2', 'weight' => 700]
        'local_files' => [],
    ],

    'footer_text' => '© Pizza Hut. All rights reserved.',
    'terms_url' => '#',
    'order_now_url' => '',
];
