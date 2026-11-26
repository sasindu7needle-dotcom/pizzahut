import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Brand colours are CSS variables ("R G B" channels) emitted by the layout
 * from config/brand.php, so the exact Pizza Hut values can be changed there
 * without rebuilding assets. Usage: bg-brand-red, text-brand-gold/80, ...
 */
const brand = (name) => `rgb(var(--brand-${name}) / <alpha-value>)`;

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            colors: {
                brand: {
                    red: brand('red'),
                    'red-dark': brand('red-dark'),
                    black: brand('black'),
                    white: brand('white'),
                    gold: brand('gold'),
                },
            },
            fontFamily: {
                // Swappable in config/brand.php ("fonts").
                display: ['var(--font-display)', 'Bangers', '"Luckiest Guy"', 'Impact', 'sans-serif'],
                body: ['var(--font-body)', 'Poppins', ...defaultTheme.fontFamily.sans],
                sans: ['var(--font-body)', 'Poppins', ...defaultTheme.fontFamily.sans],
                receipt: ['"Courier New"', 'ui-monospace', 'monospace'],
            },
            minHeight: { touch: '64px' },
            minWidth: { touch: '64px' },
            boxShadow: {
                glow: '0 0 24px rgb(var(--brand-red) / .55), 0 0 64px rgb(var(--brand-red) / .25)',
                'glow-gold': '0 0 24px rgb(var(--brand-gold) / .55), 0 0 64px rgb(var(--brand-gold) / .25)',
                glass: '0 8px 32px rgb(0 0 0 / .45), inset 0 1px 0 rgb(255 255 255 / .08)',
            },
            keyframes: {
                'bokeh-drift': {
                    '0%, 100%': { transform: 'translate3d(0,0,0) scale(1)', opacity: '.55' },
                    '50%': { transform: 'translate3d(2vw,-3vh,0) scale(1.15)', opacity: '.9' },
                },
                'pulse-glow': {
                    '0%, 100%': { boxShadow: '0 0 0 0 rgb(var(--brand-red) / .7)' },
                    '50%': { boxShadow: '0 0 0 18px rgb(var(--brand-red) / 0)' },
                },
                'spin-slow': { to: { transform: 'rotate(360deg)' } },
            },
            animation: {
                'bokeh-drift': 'bokeh-drift 12s ease-in-out infinite',
                'pulse-glow': 'pulse-glow 1.8s ease-out infinite',
                'spin-slow': 'spin-slow 2.4s linear infinite',
            },
        },
    },

    plugins: [forms],
};
