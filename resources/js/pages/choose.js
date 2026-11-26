/**
 * Pizza variety carousel: scroll-snap track (native touch swipe), arrow
 * buttons for the kiosk, dot indicators, and card selection.
 */
export default (options = {}) => ({
    selected: options.selected ?? null,
    active: 0,
    count: 0,

    init() {
        this.count = this.cards().length;

        // Track which card is centred while swiping.
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) this.active = Number(entry.target.dataset.index);
            });
        }, { root: this.$refs.track, threshold: 0.6 });

        this.cards().forEach((card) => observer.observe(card));

        if (this.selected !== null) {
            const index = this.cards().findIndex((c) => Number(c.dataset.id) === Number(this.selected));
            if (index >= 0) this.$nextTick(() => this.go(index, 'instant'));
        }
    },

    cards() {
        return [...this.$refs.track.querySelectorAll('[data-card]')];
    },

    go(index, behavior = 'smooth') {
        const cards = this.cards();
        const card = cards[Math.max(0, Math.min(index, cards.length - 1))];
        card?.scrollIntoView({ behavior, inline: 'center', block: 'nearest' });
    },

    prev() { this.go(this.active - 1); },
    next() { this.go(this.active + 1); },

    pick(id, index) {
        this.selected = id;
        this.go(index);
    },
});
