import { prefersReducedMotion } from './motion';

/**
 * 3D tilt for [data-tilt] cards.
 *  - Mouse/pen: follows the pointer while hovering.
 *  - Touch (kiosk): tilts toward the finger while pressed, springs back on release.
 * The element's first [data-tilt-inner] child receives the transform; a
 * --glare-x/--glare-y CSS variable pair drives an optional light sheen.
 */
const MAX_DEG = 10;

function apply(card, event) {
    const inner = card.querySelector('[data-tilt-inner]') ?? card;
    const rect = card.getBoundingClientRect();
    const px = (event.clientX - rect.left) / rect.width;   // 0..1
    const py = (event.clientY - rect.top) / rect.height;

    inner.style.transition = 'transform 80ms linear';
    inner.style.transform =
        `perspective(900px) rotateX(${(0.5 - py) * MAX_DEG * 2}deg) rotateY(${(px - 0.5) * MAX_DEG * 2}deg) scale(1.02)`;
    inner.style.setProperty('--glare-x', `${px * 100}%`);
    inner.style.setProperty('--glare-y', `${py * 100}%`);
}

function reset(card) {
    const inner = card.querySelector('[data-tilt-inner]') ?? card;
    inner.style.transition = 'transform 500ms cubic-bezier(.2,.9,.3,1.3)';
    inner.style.transform = '';
}

export function initTilt() {
    if (prefersReducedMotion()) return;

    document.addEventListener('pointermove', (event) => {
        if (event.pointerType === 'touch') return;
        const card = event.target.closest?.('[data-tilt]');
        if (card) apply(card, event);
    }, { passive: true });

    document.addEventListener('pointerdown', (event) => {
        const card = event.target.closest?.('[data-tilt]');
        if (card && event.pointerType === 'touch') apply(card, event);
    }, { passive: true });

    const release = (event) => {
        const card = event.target.closest?.('[data-tilt]');
        if (card) reset(card);
    };

    document.addEventListener('pointerout', (event) => {
        const card = event.target.closest?.('[data-tilt]');
        if (card && !card.contains(event.relatedTarget)) reset(card);
    }, { passive: true });
    document.addEventListener('pointerup', release, { passive: true });
    document.addEventListener('pointercancel', release, { passive: true });
}
