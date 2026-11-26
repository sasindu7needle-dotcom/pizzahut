/**
 * Decides WHEN and WHAT falls.
 *
 * Difficulty ramps over the round:
 *  - spawn interval eases from spawn.maxMs down to spawn.minMs
 *  - fall speed eases from speedMin up to speedMax (scaled to stage height)
 *  - in the final phase the share of wrong items increases
 * Toppings the player still needs are 3× more likely, so the full-recipe
 * bonus is always reachable.
 */
const lerp = (a, b, t) => a + (b - a) * t;
const rand = (min, max) => min + Math.random() * (max - min);

export class Spawner {
    constructor(config, scorer) {
        this.config = config;
        this.spawn = config.spawn;
        this.scorer = scorer;
        this.recipe = config.recipe;
        this.distractors = config.distractors;
        this.durationMs = config.duration * 1000;
        this.nextAt = 300;     // first item almost immediately
        this.count = 0;
        this.lastCorrectId = null;
    }

    progress(elapsed) {
        return Math.min(1, elapsed / this.durationMs);
    }

    /** @returns {null | {ingredient, isCorrect, speedPxPerSec1080}} */
    update(elapsed) {
        if (elapsed < this.nextAt || this.count >= this.spawn.maxSpawns - 5) return null;

        const p = this.progress(elapsed);
        const ease = Math.pow(p, 0.8);
        const interval = lerp(this.spawn.maxMs, this.spawn.minMs, ease) * rand(0.85, 1.15);
        // Never faster than the server's assumed minimum.
        this.nextAt = elapsed + Math.max(this.spawn.minMs, interval);
        this.count++;

        const inFinal = elapsed >= this.durationMs - this.spawn.finalPhaseSeconds * 1000;
        const ratio = inFinal ? this.spawn.finalPhaseCorrectRatio : this.spawn.correctRatio;
        const isCorrect = this.distractors.length === 0 || Math.random() < ratio;

        const ingredient = isCorrect ? this.pickCorrect() : this.pick(this.distractors);
        const speed = lerp(this.spawn.speedMin, this.spawn.speedMax, ease) * rand(0.9, 1.15);

        return { ingredient, isCorrect, speed };
    }

    pickCorrect() {
        const weighted = this.recipe.map((r) => ({
            item: r,
            weight: (this.scorer.needed(r.id) > 0 ? 3 : 1) * (r.id === this.lastCorrectId ? 0.5 : 1),
        }));
        const total = weighted.reduce((s, w) => s + w.weight, 0);
        let roll = Math.random() * total;
        for (const w of weighted) {
            roll -= w.weight;
            if (roll <= 0) {
                this.lastCorrectId = w.item.id;
                return w.item;
            }
        }
        return this.recipe[0];
    }

    pick(list) {
        return list[Math.floor(Math.random() * list.length)];
    }
}
