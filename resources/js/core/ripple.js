/**
 * Touch ripple for any element with [data-ripple] (buttons, cards).
 * Uses event delegation so dynamically added elements work too.
 */
export function initRipples() {
    document.addEventListener('pointerdown', (event) => {
        const target = event.target.closest('[data-ripple]');
        if (!target) return;

        const rect = target.getBoundingClientRect();
        const size = Math.max(rect.width, rect.height);
        const ripple = document.createElement('span');

        ripple.className = 'ripple';
        ripple.style.width = ripple.style.height = `${size}px`;
        ripple.style.left = `${event.clientX - rect.left - size / 2}px`;
        ripple.style.top = `${event.clientY - rect.top - size / 2}px`;

        if (getComputedStyle(target).position === 'static') {
            target.style.position = 'relative';
        }
        target.style.overflow = 'hidden';
        target.appendChild(ripple);

        ripple.addEventListener('animationend', () => ripple.remove(), { once: true });
    }, { passive: true });
}
