import { gsap } from 'gsap';

/**
 * Visual feedback: canvas particles (sparkles/crumbs), floating score text,
 * screen shake and colour flashes. One shared canvas, updated from the
 * game's frame loop only while particles exist.
 */
export class Effects {
    constructor({ canvas, floatLayer, flash, shakeTarget }) {
        this.canvas = canvas;
        this.ctx = canvas.getContext('2d');
        this.floatLayer = floatLayer;
        this.flashEl = flash;
        this.shakeTarget = shakeTarget;
        this.particles = [];
        this.reduced = !!window.PH?.reducedMotion;

        // Pooled floating-text nodes.
        this.floats = Array.from({ length: 12 }, () => {
            const el = document.createElement('div');
            el.className = 'float-text';
            floatLayer.appendChild(el);
            return el;
        });
        this.floatIndex = 0;
    }

    resize(width, height) {
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        this.canvas.width = Math.round(width * dpr);
        this.canvas.height = Math.round(height * dpr);
        this.canvas.style.width = `${width}px`;
        this.canvas.style.height = `${height}px`;
        this.ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        this.w = width;
        this.h = height;
    }

    /** Sparkle burst at a stage point. */
    burst(x, y, color = '#FFD54A', count = 18, { speed = 380, gravity = 600, size = 5 } = {}) {
        if (this.reduced) count = Math.ceil(count / 4);
        for (let i = 0; i < count; i++) {
            const a = Math.random() * Math.PI * 2;
            const v = speed * (0.35 + Math.random() * 0.65);
            this.particles.push({
                x, y,
                vx: Math.cos(a) * v,
                vy: Math.sin(a) * v - speed * 0.3,
                life: 1,
                decay: 1.4 + Math.random() * 1.2,
                size: size * (0.6 + Math.random() * 0.8),
                color: Math.random() < 0.35 ? '#FFFFFF' : color,
                gravity,
                star: Math.random() < 0.4,
            });
        }
        if (this.particles.length > 400) this.particles.splice(0, this.particles.length - 400);
    }

    update(dt) {
        if (!this.particles.length && !this.dirty) return;
        const s = dt / 1000;
        const ctx = this.ctx;
        ctx.clearRect(0, 0, this.w, this.h);
        this.dirty = this.particles.length > 0;

        for (let i = this.particles.length - 1; i >= 0; i--) {
            const p = this.particles[i];
            p.vy += p.gravity * s;
            p.x += p.vx * s;
            p.y += p.vy * s;
            p.life -= p.decay * s;
            if (p.life <= 0) { this.particles.splice(i, 1); continue; }

            ctx.globalAlpha = Math.max(0, p.life);
            ctx.fillStyle = p.color;
            if (p.star) {
                this.drawStar(ctx, p.x, p.y, p.size * 1.4);
            } else {
                ctx.beginPath();
                ctx.arc(p.x, p.y, p.size * p.life, 0, Math.PI * 2);
                ctx.fill();
            }
        }
        ctx.globalAlpha = 1;
    }

    drawStar(ctx, x, y, r) {
        ctx.beginPath();
        for (let i = 0; i < 8; i++) {
            const rad = i % 2 === 0 ? r : r * 0.35;
            const a = (i * Math.PI) / 4;
            ctx.lineTo(x + Math.cos(a) * rad, y + Math.sin(a) * rad);
        }
        ctx.closePath();
        ctx.fill();
    }

    /** Floating "+10" / "−5" / "COMBO x2!" text. */
    floatText(x, y, text, kind = 'good') {
        const el = this.floats[this.floatIndex++ % this.floats.length];
        gsap.killTweensOf(el);
        el.textContent = text;
        el.className = `float-text is-${kind}`;
        gsap.fromTo(el,
            { x, y, xPercent: -50, yPercent: -50, scale: 0.4, autoAlpha: 1 },
            { y: y - 110, scale: kind === 'combo' ? 1.3 : 1, duration: 0.9, ease: 'power2.out' });
        gsap.to(el, { autoAlpha: 0, duration: 0.35, delay: 0.65 });
    }

    shake(strength = 10) {
        if (this.reduced) return;
        gsap.killTweensOf(this.shakeTarget, 'x,y');
        gsap.fromTo(this.shakeTarget, { x: 0, y: 0 }, {
            keyframes: [
                { x: -strength, y: strength * 0.4 },
                { x: strength * 0.8, y: -strength * 0.3 },
                { x: -strength * 0.5, y: strength * 0.2 },
                { x: 0, y: 0 },
            ],
            duration: 0.35,
            ease: 'power1.out',
        });
    }

    flash(kind = 'bad') {
        this.flashEl.className = `game-flash is-${kind}`;
        gsap.fromTo(this.flashEl, { autoAlpha: kind === 'bad' ? 0.55 : 0.3 }, { autoAlpha: 0, duration: 0.45, ease: 'power2.out' });
    }
}
