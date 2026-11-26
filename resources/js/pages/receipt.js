import { gsap } from 'gsap';
import { prefersReducedMotion } from '../core/motion';

/**
 * Receipt screen: the paper slides up from the bottom like it is being
 * printed, lines tick in one by one and the total counts up.
 */
export function initReceipt() {
    const root = document.querySelector('[data-receipt-page]');
    if (!root) return;

    const paper = root.querySelector('[data-receipt]');
    const lines = paper.querySelectorAll('[data-line]');
    const total = paper.querySelector('[data-count-to]');

    if (prefersReducedMotion()) return;

    const target = Number(total?.dataset.countTo ?? 0);
    const counter = { v: 0 };
    if (total) total.textContent = '0';

    gsap.timeline({ delay: 0.45 })
        .from(paper, { yPercent: 60, opacity: 0, rotate: -2, duration: 0.9, ease: 'power3.out' })
        .from(lines, { opacity: 0, x: -14, duration: 0.25, stagger: 0.05, ease: 'power1.out' }, 0.25)
        .to(counter, {
            v: target,
            duration: Math.min(1.6, 0.4 + target / 400),
            ease: 'power2.out',
            onUpdate: () => { if (total) total.textContent = Math.round(counter.v); },
        }, '-=0.4')
        .fromTo(total, { scale: 1 }, { scale: 1.06, yoyo: true, repeat: 1, duration: 0.15, transformOrigin: 'right center' });

    // The pizza breathes gently while waiting for the bake tap.
    gsap.to(root.querySelector('[data-receipt-pizza]'), {
        rotate: 6, duration: 4, yoyo: true, repeat: -1, ease: 'sine.inOut',
    });
}
