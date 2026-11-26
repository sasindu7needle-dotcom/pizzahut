/**
 * Kiosk idle reset.
 *
 * On screens with <body data-idle="on">: after `idleTimeout` seconds with no
 * touch / click / key, show a 10-second "Still there?" countdown, then go
 * to /kiosk/reset (clears this browser's player and returns to landing).
 * Any interaction (or "I'm still here!") cancels it.
 */
const WARNING_SECONDS = 10;

export function initIdle({ idleTimeout = 60, resetUrl = '/' } = {}, navigate) {
    if (document.body.dataset.idle !== 'on' || !idleTimeout) return;

    const overlay = document.getElementById('ph-idle');
    const count = overlay?.querySelector('[data-idle-count]');
    const warnAfter = Math.max(5, idleTimeout - WARNING_SECONDS) * 1000;

    let idleTimer = null;
    let tickTimer = null;
    let remaining = WARNING_SECONDS;

    const hideWarning = () => {
        clearInterval(tickTimer);
        overlay?.classList.add('hidden');
        overlay?.classList.remove('grid');
    };

    const expire = () => {
        hideWarning();
        stop();
        navigate(resetUrl);
    };

    const showWarning = () => {
        if (!overlay) return expire();
        remaining = WARNING_SECONDS;
        count.textContent = remaining;
        overlay.classList.remove('hidden');
        overlay.classList.add('grid');
        overlay.querySelector('[data-idle-stay]')?.focus({ preventScroll: true });
        tickTimer = setInterval(() => {
            remaining -= 1;
            count.textContent = Math.max(0, remaining);
            if (remaining <= 0) expire();
        }, 1000);
    };

    const reset = () => {
        hideWarning();
        clearTimeout(idleTimer);
        idleTimer = setTimeout(showWarning, warnAfter);
    };

    const events = ['pointerdown', 'keydown', 'wheel', 'touchstart', 'input'];
    const stop = () => {
        clearTimeout(idleTimer);
        events.forEach((e) => window.removeEventListener(e, reset, true));
    };

    events.forEach((e) => window.addEventListener(e, reset, { capture: true, passive: true }));
    reset();

    // Page restored from the back/forward cache: start counting afresh.
    window.addEventListener('pageshow', (e) => { if (e.persisted) reset(); });
}

/** Fullscreen toggle for the kiosk (header button). */
export function fullscreenStore() {
    const supported = !!document.documentElement.requestFullscreen;
    const store = {
        supported,
        active: !!document.fullscreenElement,
        async toggle() {
            try {
                if (document.fullscreenElement) await document.exitFullscreen();
                else await document.documentElement.requestFullscreen({ navigationUI: 'hide' });
            } catch { /* denied — ignore */ }
        },
    };
    document.addEventListener('fullscreenchange', () => {
        window.Alpine.store('fullscreen').active = !!document.fullscreenElement;
    });
    return store;
}
