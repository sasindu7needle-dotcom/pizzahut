import { gsap } from 'gsap';

/**
 * Prepare screen: N seconds to study the recipe (shrinking bar), then a
 * full-screen 3-2-1-GO! countdown, then into the game.
 */
export default ({ studySeconds = 5, playUrl }) => ({
    remaining: studySeconds,
    progress: 100,
    phase: 'study',        // study | countdown
    countText: '',
    timer: null,

    init() {
        const started = performance.now();
        const total = studySeconds * 1000;

        // Wait for the page reveal before starting the clock.
        setTimeout(() => {
            const tick = (now) => {
                if (this.phase !== 'study') return;
                const elapsed = now - started - 700;
                this.progress = Math.max(0, 100 - (Math.max(elapsed, 0) / total) * 100);
                this.remaining = Math.max(0, Math.ceil((total - Math.max(elapsed, 0)) / 1000));
                if (elapsed >= total) this.countdown();
                else this.timer = requestAnimationFrame(tick);
            };
            this.timer = requestAnimationFrame(tick);
        }, 700);
    },

    /** "I'm ready" skips the rest of the study time. */
    ready() {
        this.countdown();
    },

    countdown() {
        if (this.phase === 'countdown') return;
        this.phase = 'countdown';
        cancelAnimationFrame(this.timer);

        const steps = ['3', '2', '1', 'GO!'];
        const reduced = window.PH?.reducedMotion;
        const tl = gsap.timeline({
            onComplete: () => window.PH.navigate(playUrl),
        });

        tl.to(this.$refs.overlay, { autoAlpha: 1, duration: 0.25 });

        steps.forEach((text) => {
            tl.call(() => { this.countText = text; });
            if (reduced) {
                tl.to({}, { duration: 0.7 });
            } else {
                tl.fromTo(this.$refs.count,
                    { scale: 2.6, autoAlpha: 0, rotate: -8 },
                    { scale: 1, autoAlpha: 1, rotate: 0, duration: 0.45, ease: 'back.out(2.2)' })
                    .to(this.$refs.count, { scale: 0.6, autoAlpha: 0, duration: 0.3, ease: 'power2.in' }, '+=0.15');
            }
        });
    },

    destroy() {
        cancelAnimationFrame(this.timer);
    },
});
