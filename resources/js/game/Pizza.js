import { gsap } from 'gsap';

/**
 * The pizza base at the bottom of the stage. Caught toppings land here and
 * STAY, building the pizza in real time. Every placement is recorded in a
 * normalised layout (x/y in -1..1 of the sauce radius) that is sent to the
 * server and reused for the receipt + oven cinematic.
 */
const SAUCE_RADIUS = 0.41;   // sauce radius as a fraction of pizza width (82/200 in the SVG)
const TOPPING_SIZE = 0.15;   // topping width as a fraction of pizza width

export class Pizza {
    constructor(el, toppingsLayer, stage) {
        this.el = el;
        this.layer = toppingsLayer;
        this.stage = stage;
        this.layout = [];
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
     * Choose a free spot on the sauce. Tries a few random points and keeps
     * the one furthest from existing toppings so the pizza fills evenly.
     */
    pickSpot() {
        let best = null;
        for (let i = 0; i < 12; i++) {
            const r = Math.sqrt(Math.random()) * 0.86;
            const a = Math.random() * Math.PI * 2;
            const spot = { x: r * Math.cos(a), y: r * Math.sin(a) };
            const nearest = this.layout.reduce(
                (min, t) => Math.min(min, Math.hypot(t.x - spot.x, t.y - spot.y)), Infinity);
            if (!best || nearest > best.nearest) best = { ...spot, nearest };
            if (nearest > 0.3) break;
        }

        return {
            x: best.x,
            y: best.y,
            rot: Math.round(Math.random() * 360),
            scale: Math.round((0.9 + Math.random() * 0.2) * 100) / 100,
            // stage coordinates for the flight animation
            stageX: this.rect.cx + best.x * this.rect.size * SAUCE_RADIUS,
            stageY: this.rect.cy + best.y * this.rect.size * SAUCE_RADIUS,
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
