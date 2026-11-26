import { gsap } from 'gsap';
import { prefersReducedMotion } from './motion';

/**
 * Lightweight canvas confetti (no library). Creates a full-screen canvas,
 * runs until every piece has fallen out of view, then removes itself.
 *
 *   confetti({ x: 0.5, y: 0.6, count: 160 })   // x/y as fractions of the viewport
 */
const COLORS = ['#E31837', '#F6B425', '#FFFFFF', '#FF7A1F', '#5BE36B'];

export function confetti({ x = 0.5, y = 0.5, count = 150, spread = 1, colors = null } = {}) {
    if (prefersReducedMotion()) return;

    const palette = colors ?? readBrandColors();
    const canvas = document.createElement('canvas');
    canvas.setAttribute('aria-hidden', 'true');
    Object.assign(canvas.style, { position: 'fixed', inset: '0', width: '100%', height: '100%', pointerEvents: 'none', zIndex: 60 });
    document.body.appendChild(canvas);

    const ctx = canvas.getContext('2d');
    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    const w = window.innerWidth;
    const h = window.innerHeight;
    canvas.width = w * dpr;
    canvas.height = h * dpr;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

    const ox = x * w;
    const oy = y * h;
    const power = Math.max(w, h) * 0.9;
    const pieces = Array.from({ length: count }, () => {
        const a = -Math.PI / 2 + (Math.random() - 0.5) * Math.PI * 1.1 * spread;
        const v = power * (0.45 + Math.random() * 0.75);
        return {
            x: ox, y: oy,
            vx: Math.cos(a) * v,
            vy: Math.sin(a) * v,
            w: 8 + Math.random() * 8,
            h: 5 + Math.random() * 6,
            rot: Math.random() * Math.PI,
            vr: (Math.random() - 0.5) * 14,
            tilt: Math.random() * Math.PI,
            color: palette[(Math.random() * palette.length) | 0],
        };
    });

    const tick = (time, deltaTime) => {
        const s = Math.min(deltaTime, 50) / 1000;
        ctx.clearRect(0, 0, w, h);
        let alive = 0;

        for (const p of pieces) {
            if (p.y > h + 40) continue;
            alive++;
            p.vx *= 0.985;
            p.vy = p.vy * 0.985 + 900 * s;
            p.x += p.vx * s;
            p.y += p.vy * s;
            p.rot += p.vr * s;
            p.tilt += 6 * s;

            ctx.save();
            ctx.translate(p.x, p.y);
            ctx.rotate(p.rot);
            ctx.scale(1, Math.cos(p.tilt));
            ctx.fillStyle = p.color;
            ctx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h);
            ctx.restore();
        }

        if (!alive) {
            gsap.ticker.remove(tick);
            canvas.remove();
        }
    };

    gsap.ticker.add(tick);
}

function readBrandColors() {
    const css = getComputedStyle(document.documentElement);
    const toHex = (name) => {
        const v = css.getPropertyValue(name).trim();
        return v ? `rgb(${v.split(/\s+/).join(',')})` : null;
    };
    const brand = [toHex('--brand-red'), toHex('--brand-gold'), toHex('--brand-white')].filter(Boolean);
    return brand.length ? [...brand, '#FF7A1F', '#5BE36B'] : COLORS;
}
