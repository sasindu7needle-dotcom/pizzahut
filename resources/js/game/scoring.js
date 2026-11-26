/**
 * Live scoring for the HUD.
 *
 * MIRRORS app/Services/ScoreCalculator.php — the server recalculates the
 * real score from the event log, so keep these rules identical.
 */
export class Scorer {
    /**
     * @param {Array<{id:number, required:number}>} recipe
     * @param {object} rules points_correct, points_wrong, missed_penalty,
     *                       combo_threshold, combo_multiplier, combo_duration, all_toppings_bonus
     */
    constructor(recipe, rules) {
        this.rules = rules;
        this.required = new Map(recipe.map((r) => [r.id, r.required]));
        this.collected = new Map(recipe.map((r) => [r.id, 0]));
        this.score = 0;
        this.correct = 0;
        this.wrong = 0;
        this.missed = 0;
        this.streak = 0;
        this.bestStreak = 0;
        this.comboUntil = -1;
        this.bonus = false;
    }

    isRecipe(id) {
        return this.required.has(id);
    }

    comboActive(t) {
        return t <= this.comboUntil;
    }

    /**
     * Apply one event and return what happened (for feedback/animations).
     * @returns {{correct:boolean, delta:number, multiplier:number, comboStarted:boolean}}
     */
    apply({ t, ingredient_id: id, result }) {
        const r = this.rules;
        const before = this.score;

        if (result === 'missed') {
            if (this.isRecipe(id)) {
                this.missed++;
                this.score = Math.max(0, this.score - r.missed_penalty);
            }
            return { correct: false, delta: this.score - before, multiplier: 1, comboStarted: false };
        }

        if (this.isRecipe(id)) {
            this.correct++;
            this.collected.set(id, this.collected.get(id) + 1);

            const multiplier = t <= this.comboUntil ? r.combo_multiplier : 1;
            this.score += r.points_correct * multiplier;

            this.streak++;
            this.bestStreak = Math.max(this.bestStreak, this.streak);

            const threshold = Math.max(1, r.combo_threshold);
            const comboStarted = this.streak % threshold === 0;
            if (comboStarted) this.comboUntil = t + r.combo_duration * 1000;

            return { correct: true, delta: this.score - before, multiplier, comboStarted };
        }

        this.wrong++;
        this.score = Math.max(0, this.score - r.points_wrong);
        this.streak = 0;
        this.comboUntil = -1;
        return { correct: false, delta: this.score - before, multiplier: 1, comboStarted: false };
    }

    /** How many more of each topping are still needed (for spawn weighting / HUD). */
    needed(id) {
        return Math.max(0, (this.required.get(id) ?? 0) - (this.collected.get(id) ?? 0));
    }

    allCollected() {
        for (const [id, req] of this.required) {
            if (this.collected.get(id) < req) return false;
        }
        return this.required.size > 0;
    }

    /** Adds the full-recipe bonus at the end of the round. */
    finalize() {
        this.bonus = this.allCollected();
        if (this.bonus) this.score += this.rules.all_toppings_bonus;
        return this.score;
    }

    get accuracy() {
        const attempts = this.correct + this.wrong;
        return attempts ? Math.round((this.correct / attempts) * 10000) / 100 : 0;
    }
}
