import { gsap } from 'gsap';

/**
 * Heads-up display: timer badge, score, combo meter and per-topping
 * counters (right panel on desktop/kiosk + compact strip on mobile).
 * Only touches the DOM when a value actually changes.
 */
export class Hud {
    constructor(root, { recipe, rules, audio, duration = 60 }) {
        this.root = root;
        // Amber/red timer thresholds scale with the admin-set round time:
        // 20s/10s for a 60s+ round, proportionally less for shorter ones.
        this.warnAt = Math.min(20, Math.ceil(duration / 3));
        this.dangerAt = Math.min(10, Math.ceil(duration / 6));
        this.audio = audio;
        this.rules = rules;
        this.recipe = new Map(recipe.map((r) => [r.id, r]));
        this.timeEls = root.querySelectorAll('[data-hud="time"]');
        this.timeBadges = root.querySelectorAll('[data-hud="time-badge"]');
        this.scoreEls = root.querySelectorAll('[data-hud="score"]');
        this.combo = root.querySelector('[data-hud="combo"]');
        this.comboBar = root.querySelector('[data-hud="combo-bar"]');
        this.streakDots = root.querySelectorAll('[data-hud="streak"] > span');
        this.lastSecond = null;
        this.displayScore = { v: 0 };
        this.comboVisible = false;
    }

    setTime(remainingMs) {
        const sec = Math.max(0, Math.ceil(remainingMs / 1000));
        if (sec === this.lastSecond) return;
        this.lastSecond = sec;

        this.timeEls.forEach((el) => { el.textContent = sec; });
        this.timeBadges.forEach((badge) => {
            badge.classList.toggle('is-warn', sec <= this.warnAt && sec > this.dangerAt);
            badge.classList.toggle('is-danger', sec <= this.dangerAt);
            if (!window.PH?.reducedMotion) {
                gsap.fromTo(badge, { scale: sec <= this.dangerAt ? 1.15 : 1.06 }, { scale: 1, duration: 0.4, ease: 'power2.out' });
            }
        });

        if (sec <= this.dangerAt && sec > 0) this.audio.play('tick');
    }

    setScore(score) {
        gsap.to(this.displayScore, {
            v: score,
            duration: 0.4,
            ease: 'power1.out',
            onUpdate: () => {
                const text = Math.round(this.displayScore.v);
                this.scoreEls.forEach((el) => { el.textContent = text; });
            },
        });
        this.scoreEls.forEach((el) => gsap.fromTo(el, { scale: 1.3 }, { scale: 1, duration: 0.3, ease: 'back.out(3)' }));
    }

    /** Streak dots + "×2" badge with remaining combo time. */
    setCombo(streak, comboRemainingMs) {
        const threshold = Math.max(1, this.rules.combo_threshold);
        const filled = streak % threshold === 0 && streak > 0 ? threshold : streak % threshold;
        this.streakDots.forEach((dot, i) => dot.classList.toggle('is-on', i < filled));

        const active = comboRemainingMs > 0;
        if (active !== this.comboVisible) {
            this.comboVisible = active;
            this.combo?.classList.toggle('is-active', active);
        }
        if (active && this.comboBar) {
            this.comboBar.style.transform = `scaleX(${comboRemainingMs / (this.rules.combo_duration * 1000)})`;
        }
    }

    setCounter(id, count) {
        const recipe = this.recipe.get(id);
        if (!recipe) return;
        const done = count >= recipe.required;

        this.root.querySelectorAll(`[data-counter="${id}"]`).forEach((card) => {
            card.querySelector('[data-count]').textContent = `${count}/${recipe.required}`;
            const bar = card.querySelector('[data-progress]');
            if (bar) bar.style.transform = `scaleX(${Math.min(1, count / recipe.required)})`;
            const wasDone = card.classList.contains('is-done');
            card.classList.toggle('is-done', done);
            gsap.fromTo(card, { scale: done && !wasDone ? 1.25 : 1.1 }, { scale: 1, duration: 0.4, ease: 'back.out(3)' });
        });
    }
}
