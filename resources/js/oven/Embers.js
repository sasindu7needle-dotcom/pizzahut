import { gsap } from 'gsap';

/**
 * Glowing embers rising from the oven. `intensity` (0..4) controls the
 * spawn rate and can be tweened by the timeline ("fire intensifies").
 */
export class Embers {
    constructor(canvas, reduced = false) {
        this.canvas = canvas;
        this.ctx = canvas.getContext('2d');
        this.reduced = reduced;
        this.particles = [];
        this.intensity = 1;
        this.sources = [];   // [{x, y, w}] in canvas px
        this.carry = 0;
        this.tick = this.tick.bind(this);
        this.resize();
    }

    resize() {
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        const r = this.canvas.getBoundingClientRect();
        this.w = r.width;
        this.h = r.height;
        this.canvas.width = Math.round(r.width * dpr);
        this.canvas.height = Math.round(r.height * dpr);
        this.ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    }

    setSources(sources) {
        this.sources = sources;
    }

    start() {
        if (this.reduced) return;
        gsap.ticker.add(this.tick);
    }

    stop() {
        gsap.ticker.remove(this.tick);
        this.ctx.clearRect(0, 0, this.w, this.h);
    }

    spawn() {
        const src = this.sources[(Math.random() * this.sources.length) | 0];
        if (!src) return;
        this.particles.push({
            x: src.x + (Math.random() - 0.5) * src.w,
            y: src.y,
            vx: (Math.random() - 0.5) * 40,
            vy: -(60 + Math.random() * 120) * (0.8 + this.intensity * 0.25),
            life: 1,
            decay: 0.35 + Math.random() * 0.5,
            size: 1.2 + Math.random() * 2.6,
            wobble: Math.random() * Math.PI * 2,
        });
    }

    tick(time, deltaTime) {
        const s = Math.min(deltaTime, 50) / 1000;
        const ctx = this.ctx;

        this.carry += this.intensity * 28 * s;
        while (this.carry >= 1 && this.particles.length < 260) {
            this.spawn();
            this.carry -= 1;
        }

        ctx.clearRect(0, 0, this.w, this.h);
        ctx.globalCompositeOperation = 'lighter';

        for (let i = this.particles.length - 1; i >= 0; i--) {
            const p = this.particles[i];
            p.wobble += 3 * s;
            p.x += (p.vx + Math.sin(p.wobble) * 30) * s;
            p.y += p.vy * s;
            p.life -= p.decay * s;
            if (p.life <= 0 || p.y < -10) { this.particles.splice(i, 1); continue; }

            const a = Math.max(0, p.life);
            ctx.fillStyle = `rgba(255, ${140 + ((a * 100) | 0)}, 40, ${a})`;
            ctx.beginPath();
            ctx.arc(p.x, p.y, p.size, 0, Math.PI * 2);
            ctx.fill();
        }

        ctx.globalCompositeOperation = 'source-over';
    }
}
