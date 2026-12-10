import { gsap } from 'gsap';
import { prefersReducedMotion } from '../core/motion';
import { confetti } from '../core/confetti';
import { GameAudio } from '../game/Audio';

/**
 * Result screen: score counts up, stars pop in one by one, confetti for a
 * top-3 rank or a new voucher.
 */
export function initResult() {
    const root = document.querySelector('[data-result]');
    if (!root) return;

    const scoreEl = root.querySelector('[data-score]');
    const stars = root.querySelectorAll('[data-star]');
    const voucher = root.querySelector('[data-voucher]');
    const winCard = root.querySelector('[data-win-card]');
    const celebrate = root.dataset.celebrate === '1';
    const target = Number(scoreEl?.dataset.score ?? 0);

    if (prefersReducedMotion()) return;

    const audio = new GameAudio();
    const counter = { v: 0 };
    scoreEl.textContent = '0';
    gsap.set(stars, { scale: 0, rotate: -30 });

    const tl = gsap.timeline({ delay: 0.7 });
    tl.to(counter, {
        v: target,
        duration: Math.min(2, 0.6 + target / 500),
        ease: 'power2.out',
        onUpdate: () => { scoreEl.textContent = Math.round(counter.v); },
    })
        .fromTo(scoreEl, { scale: 1 }, { scale: 1.12, duration: 0.15, yoyo: true, repeat: 1 });

    stars.forEach((star, i) => {
        const on = star.dataset.on === '1';
        tl.to(star, {
            scale: 1,
            rotate: 0,
            duration: 0.45,
            ease: 'back.out(3)',
            onStart: () => { if (on) audio.play('ding'); },
        }, i === 0 ? '>-0.1' : '>-0.2');
    });

    if (voucher) {
        tl.fromTo(voucher, { scale: 0.8, rotate: -4 }, { scale: 1, rotate: 0, duration: 0.6, ease: 'elastic.out(1, 0.5)' }, '>-0.1');
    }

    if (winCard) {
        tl.fromTo(winCard, { scale: 0.7, rotate: 4 }, { scale: 1, rotate: 0, duration: 0.7, ease: 'elastic.out(1, 0.5)' }, '>-0.1');
    }

    if (celebrate) {
        tl.call(() => {
            audio.play('cheer');
            confetti({ x: 0.5, y: 0.35, count: 180 });
        });
    }
}
