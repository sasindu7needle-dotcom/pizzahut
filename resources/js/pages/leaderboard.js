/**
 * Public leaderboard (Alpine component "leaderboardBoard").
 * Polls /leaderboard/data; in big-screen mode it also alternates between
 * today and all-time. Rows that are new since the last poll flash briefly.
 */
const ROTATE_MS = 20000;

export default function leaderboardBoard({ rows, period, screen, refresh, dataUrl }) {
    return {
        rows,
        period,
        screen,
        fresh: new Set(),
        timer: null,
        rotateTimer: null,

        get list() {
            return this.rows[this.period] ?? [];
        },

        /** Rows below the podium (4th place onwards). */
        get rest() {
            return this.list.slice(3);
        },

        get podium() {
            // Visual order: 2nd, 1st, 3rd
            return [2, 1, 3].map((place) => ({ place, row: this.list[place - 1] ?? null }));
        },

        init() {
            this.timer = setInterval(() => this.load(), refresh * 1000);
            if (screen) {
                this.rotateTimer = setInterval(() => {
                    this.period = this.period === 'today' ? 'all' : 'today';
                }, ROTATE_MS);
            }
            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) this.load();
            });
        },

        choose(p) {
            this.period = p;
            // A manual choice pauses the big-screen rotation for one cycle.
            if (this.rotateTimer) {
                clearInterval(this.rotateTimer);
                this.rotateTimer = setInterval(() => {
                    this.period = this.period === 'today' ? 'all' : 'today';
                }, ROTATE_MS);
            }
        },

        async load() {
            try {
                const res = await fetch(dataUrl, { headers: { Accept: 'application/json' }, cache: 'no-store' });
                if (!res.ok) return;
                const data = await res.json();

                const before = new Set(Object.values(this.rows).flat().map((r) => `${r.key}:${r.score}`));
                const fresh = new Set();
                Object.values(data).flat().forEach((r) => {
                    if (!before.has(`${r.key}:${r.score}`)) fresh.add(r.key);
                });

                this.rows = data;
                this.fresh = fresh;
                if (fresh.size) setTimeout(() => { this.fresh = new Set(); }, 2500);
            } catch {
                /* offline — keep showing the last data */
            }
        },

        destroy() {
            clearInterval(this.timer);
            clearInterval(this.rotateTimer);
        },
    };
}
