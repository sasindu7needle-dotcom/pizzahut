import { gsap } from 'gsap';

/**
 * The pizza base at the bottom of the stage. Caught toppings land here and
 * STAY, building the pizza in real time. Every placement is recorded in a
 * normalised layout (x/y in -1..1 of the sauce radius) that is sent to the
 * server and reused for the receipt + oven cinematic.
 */
const SAUCE_RADIUS = 0.41;   // sauce radius as a fraction of pizza width (82/200 in the SVG)
const TOPPING_SIZE = 0.15;   // topping width as a fraction of pizza width

/**
 * Neat placement grid, in sauce-radius units (-1..1).
 * Layer 1: a hexagonal lattice (19 spots) spaced one topping apart, so the
 * first toppings sit side by side without overlapping, like a hand-topped
 * pizza. Layer 2: the gaps between them (centres of each lattice triangle),
 * used once layer 1 is full. Past that, spots are reused with a small offset.
 */
const SPACING = TOPPING_SIZE / SAUCE_RADIUS * 0.98;   // ≈ one topping width
const MAX_R = 0.76;                                   // keeps toppings on the sauce

function buildSlots() {
    const lattice = [];
    const n = 3;
    for (let j = -n; j <= n; j++) {
        for (let i = -n; i <= n; i++) {
            const x = SPACING * (i + j / 2);
            const y = SPACING * (j * Math.sqrt(3) / 2);
            if (Math.hypot(x, y) <= MAX_R) lattice.push({ x, y, layer: 1 });
        }
    }

    const gaps = [];
    const h = SPACING * Math.sqrt(3) / 2;
    for (const p of lattice) {
        // the two triangles above-right of each lattice point -> every triangle once
        for (const c of [{ x: p.x + SPACING / 2, y: p.y + h / 3 }, { x: p.x, y: p.y + (2 * h) / 3 }]) {
            if (Math.hypot(c.x, c.y) <= MAX_R) gaps.push({ ...c, layer: 2 });
        }
    }

    return [...lattice, ...gaps];
}

const SLOTS = buildSlots();

export class Pizza {
    constructor(el, toppingsLayer, stage) {
        this.el = el;
        this.layer = toppingsLayer;
        this.stage = stage;
        this.layout = [];
        this.taken = [];          // reserved spots (incl. toppings still in flight)
        this.rect = null;
        this.measure();
    }

    /** Cache geometry relative to the stage (called on resize). */
    measure() {
        const s = this.stage.getBoundingClientRect();
        const r = this.el.getBoundingClientRect();
        this.rect = {
            cx: r.left - s.left + r.width / 2,
            cy: r.top - s.top + r.height / 2,
            size: r.width,
            top: r.top - s.top,
            left: r.left - s.left,
        };
    }

    get toppingPx() {
        return this.rect.size * TOPPING_SIZE;
    }

    /** True when a stage point is over the pizza (drag & drop mode). */
    contains(x, y) {
        const dx = x - this.rect.cx;
        const dy = y - this.rect.cy;
        return Math.hypot(dx, dy) <= this.rect.size / 2;
    }

    /**
     * Reserve a neat spot for a caught topping (called when its flight
     * starts, so two toppings in the air never aim at the same place).
     *
     * Fills layer 1 before layer 2, and within a layer picks the free spot
     * that keeps the same ingredient spread apart and the pizza balanced —
     * the toppings end up evenly mixed across the whole pizza.
     */
    pickSpot(ingredient) {
        const used = this.taken;
        const free = SLOTS.map((s, i) => i).filter((i) => !used.some((t) => t.slot === i));

        let candidates;
        let jitter = 0;
        if (free.length) {
            const layer = Math.min(...free.map((i) => SLOTS[i].layer));
            candidates = free.filter((i) => SLOTS[i].layer === layer);
        } else {
            // Every spot used: stack on the least-used ones, slightly offset.
            candidates = SLOTS.map((s, i) => i);
            jitter = SPACING * 0.28;
        }

        const sumX = used.reduce((a, t) => a + t.x, 0);
        const sumY = used.reduce((a, t) => a + t.y, 0);
        let best = null;
        for (const i of candidates) {
            const s = SLOTS[i];
            let same = 2;
            let any = 2;
            for (const t of used) {
                const d = Math.hypot(t.x - s.x, t.y - s.y);
                if (t.id === ingredient.id) same = Math.min(same, d);
                any = Math.min(any, d);
            }
            const balance = Math.hypot(sumX + s.x, sumY + s.y) / (used.length + 1);
            const score = same + any * 0.5 - balance * 1.5 + Math.random() * 0.02;
            if (!best || score > best.score) best = { i, score };
        }

        const slot = SLOTS[best.i];
        const a = Math.random() * Math.PI * 2;
        const x = slot.x + Math.cos(a) * jitter;
        const y = slot.y + Math.sin(a) * jitter;
        used.push({ slot: free.length ? best.i : -1, id: ingredient.id, x, y });

        return {
            x,
            y,
            rot: Math.round(Math.random() * 360),
            scale: 1,
            // stage coordinates for the flight animation
            stageX: this.rect.cx + x * this.rect.size * SAUCE_RADIUS,
            stageY: this.rect.cy + y * this.rect.size * SAUCE_RADIUS,
        };
    }

    /** Put a topping on the pizza (after its flight lands). */
    place(ingredient, spot) {
        const img = document.createElement('img');
        img.src = ingredient.icon;
        img.alt = '';
        img.draggable = false;
        img.className = 'pizza-topping';
        img.style.left = `${50 + spot.x * SAUCE_RADIUS * 100}%`;
        img.style.top = `${50 + spot.y * SAUCE_RADIUS * 100}%`;
        img.style.width = `${TOPPING_SIZE * 100 * spot.scale}%`;
        img.style.transform = `translate(-50%, -50%) rotate(${spot.rot}deg)`;
        this.layer.appendChild(img);

        this.layout.push({ ingredient_id: ingredient.id, x: spot.x, y: spot.y, rot: spot.rot, scale: spot.scale });

        if (!window.PH?.reducedMotion) {
            gsap.fromTo(img, { scale: 1.5 }, { scale: 1, duration: 0.35, ease: 'back.out(3)' });
            gsap.fromTo(this.el, { scaleY: 0.96, scaleX: 1.03 }, { scaleY: 1, scaleX: 1, duration: 0.4, ease: 'elastic.out(1, 0.4)' });
        }
    }

    /** Normalised layout rounded for transport. */
    exportLayout() {
        return this.layout.map((t) => ({
            ingredient_id: t.ingredient_id,
            x: Math.round(t.x * 10000) / 10000,
            y: Math.round(t.y * 10000) / 10000,
            rot: t.rot,
            scale: t.scale,
        }));
    }
}
