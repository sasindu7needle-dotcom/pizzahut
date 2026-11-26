import './bootstrap';

import Alpine from 'alpinejs';
import { gsap } from 'gsap';

import { initPageTransitions, navigate } from './core/transitions';
import { initRipples } from './core/ripple';
import { initTilt } from './core/tilt';
import { prefersReducedMotion } from './core/motion';
import { initIdle, fullscreenStore } from './core/idle';

import registerForm from './pages/register';
import pizzaCarousel from './pages/choose';
import prepareScreen from './pages/prepare';
import { bootGame } from './pages/play';
import { initReceipt } from './pages/receipt';
import { bootOven } from './pages/bake';
import { initResult } from './pages/result';
import leaderboardBoard from './pages/leaderboard';

// Shared runtime config injected by the layout (window.PH_CONFIG).
const config = window.PH_CONFIG ?? {};

/**
 * Global sound preference (mute toggle in the header).
 * Persists per device so a kiosk keeps its setting between players.
 */
Alpine.store('sound', {
    on: (() => {
        let saved = null;
        try { saved = localStorage.getItem('ph.sound'); } catch { /* storage blocked */ }
        return saved === null ? config.soundOn !== false : saved === '1';
    })(),
    toggle() {
        this.on = !this.on;
        try { localStorage.setItem('ph.sound', this.on ? '1' : '0'); } catch { /* storage blocked */ }
        window.dispatchEvent(new CustomEvent('ph:sound', { detail: { on: this.on } }));
    },
});

Alpine.store('fullscreen', fullscreenStore());

// Page components
Alpine.data('registerForm', registerForm);
Alpine.data('pizzaCarousel', pizzaCarousel);
Alpine.data('prepareScreen', prepareScreen);
Alpine.data('leaderboardBoard', leaderboardBoard);

// Expose a small API for page scripts / game modules.
window.PH = {
    gsap,
    navigate,
    reducedMotion: prefersReducedMotion(),
    config,
};
window.gsap = gsap;
window.Alpine = Alpine;

Alpine.start();

initPageTransitions();
initRipples();
initTilt();
bootGame();
initReceipt();
bootOven();
initResult();
initIdle(config, navigate);
