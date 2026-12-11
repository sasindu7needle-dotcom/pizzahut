import { gsap } from 'gsap';
import { GameAudio } from './Audio';
import { Effects } from './Effects';
import { Hud } from './Hud';
import { ItemPool } from './Item';
import { Pizza } from './Pizza';
import { Scorer } from './scoring';
import { Spawner } from './Spawner';

/**
 * Pizza Hut Digital Game — round controller.
 *
 * Flow: POST start (server timestamp + config) -> round loop (admin-set length) -> TIME'S UP ->
 * POST finish (event log + pizza layout) -> receipt.
 *
 * Rendering choice: pooled, absolutely positioned DOM sprites (SVG <img>)
 * moved with translate3d. SVGs stay razor sharp at any DPI, admin-uploaded
 * PNG/WebP icons work unchanged, every sprite is its own GPU layer, and
 * touch hit-testing is free (the element receives the pointer event).
 * Particles — the one thing DOM is bad at — go on a single <canvas>.
 *
 * Timing: gameplay time pauses when the tab is hidden, wall time does not.
 * The round ends when gameplay reaches `duration` OR wall time reaches
 * `maxWallSeconds`, which keeps every submission inside the server window.
 */
const BASE_ITEM = 118;      // item size at 1080px stage height
const MIN_ITEM = 72;        // never below a comfortable touch target

export class Game {
    constructor(root, { startUrl, finishUrl, homeUrl, preview, sounds }) {
        this.root = root;
        this.startUrl = startUrl;
        this.finishUrl = finishUrl;
        this.homeUrl = homeUrl;
        this.config = preview;

        this.stage = root.querySelector('[data-stage]');
        this.overlay = root.querySelector('[data-overlay]');
        this.audio = new GameAudio(sounds);

        this.events = [];
        this.state = 'loading';      // loading | playing | paused | ended
        this.flights = new Set();
        this.drag = null;

        this.pool = new ItemPool(root.querySelector('[data-layer="items"]'), 40);
        this.pizza = new Pizza(
            root.querySelector('[data-pizza]'),
            root.querySelector('[data-pizza-toppings]'),
            this.stage,
        );
        this.effects = new Effects({
            canvas: root.querySelector('[data-layer="fx"]'),
            floatLayer: root.querySelector('[data-layer="float"]'),
            flash: root.querySelector('[data-flash]'),
            shakeTarget: root.querySelector('[data-shake]'),
        });

        // Fetch + decode every icon now, so the first appearance of a large
        // admin-uploaded PNG never stalls a frame mid-round.
        this.iconsReady = this.preloadIcons(preview);

        this.loop = this.loop.bind(this);
        this.bindInput();
        this.bindLifecycle();
        this.resize();
    }

    // ------------------------------------------------------------------
    // Setup
    // ------------------------------------------------------------------
    resize() {
        const r = this.stage.getBoundingClientRect();
        this.w = r.width;
        this.h = r.height;
        this.scale = r.height / 1080;
        this.itemSize = Math.max(MIN_ITEM, BASE_ITEM * Math.max(this.scale, Math.min(1, r.width / 1100)));
        this.effects.resize(r.width, r.height);
        this.pizza.measure();
    }

    bindLifecycle() {
        const ro = new ResizeObserver(() => this.resize());
        ro.observe(this.stage);

        document.addEventListener('visibilitychange', () => {
            if (document.hidden && this.state === 'playing') this.pause();
        });
        window.addEventListener('blur', () => {
            if (this.state === 'playing' && document.hidden) this.pause();
        });
    }

    bindInput() {
        const layer = this.stage;

        layer.addEventListener('pointerdown', (e) => {
            if (this.state === 'paused') { this.resume(); return; }
            if (this.state !== 'playing') return;

            const item = this.pool.byElement(e.target);
            if (!item || item.state !== 'falling') return;
            e.preventDefault();

            if (this.config.interaction === 'drag') {
                this.startDrag(item, e);
            } else {
                this.catch(item);
            }
        });

        layer.addEventListener('pointermove', (e) => {
            if (!this.drag || e.pointerId !== this.drag.pointerId) return;
            const p = this.toStage(e);
            this.drag.item.x = p.x;
            this.drag.item.y = p.y;
            this.drag.item.render(1.15);
        });

        const endDrag = (e) => {
            if (!this.drag || e.pointerId !== this.drag.pointerId) return;
            const { item } = this.drag;
            this.drag = null;
            item.el.classList.remove('is-grabbed');
            if (this.state === 'playing' && this.pizza.contains(item.x, item.y)) {
                this.catch(item);
            } else if (item.state === 'dragging') {
                item.state = 'falling';
            }
        };
        layer.addEventListener('pointerup', endDrag);
        layer.addEventListener('pointercancel', endDrag);

        // No context menu / long-press callouts on the kiosk.
        layer.addEventListener('contextmenu', (e) => e.preventDefault());
    }

    toStage(e) {
        const r = this.stage.getBoundingClientRect();
        return { x: e.clientX - r.left, y: e.clientY - r.top };
    }

    startDrag(item, e) {
        item.state = 'dragging';
        item.el.classList.add('is-grabbed');
        this.drag = { item, pointerId: e.pointerId };
        this.stage.setPointerCapture?.(e.pointerId);
    }

    // ------------------------------------------------------------------
    // Round lifecycle
    // ------------------------------------------------------------------
    preloadIcons(cfg) {
        const urls = new Set([...(cfg?.recipe ?? []), ...(cfg?.distractors ?? [])].map((i) => i.icon).filter(Boolean));
        // Keep references so the decoded bitmaps stay in memory.
        this.iconCache = [...urls].map((src) => {
            const img = new Image();
            img.decoding = 'async';
            img.src = src;
            return img;
        });
        return Promise.all(this.iconCache.map((img) => img.decode().catch(() => {})));
    }

    async start() {
        this.showOverlay('ready');
        // Before the server clock starts; capped so a slow network never blocks play.
        await Promise.race([this.iconsReady, new Promise((r) => setTimeout(r, 4000))]);
        try {
            const { data } = await window.axios.post(this.startUrl);
            this.config = data.config;
        } catch (error) {
            this.fail(error);
            return;
        }

        this.scorer = new Scorer(this.config.recipe, this.config.rules);
        this.spawner = new Spawner(this.config, this.scorer);
        this.hud = new Hud(this.root, { recipe: this.config.recipe, rules: this.config.rules, audio: this.audio, duration: this.config.duration });
        this.byId = new Map([...this.config.recipe, ...this.config.distractors].map((i) => [i.id, i]));

        this.durationMs = this.config.duration * 1000;
        this.maxWallMs = this.config.maxWallSeconds * 1000;
        this.elapsed = 0;
        this.wallStart = performance.now();
        this.last = performance.now();

        this.hideOverlay();
        this.state = 'playing';
        this.hud.setTime(this.durationMs);
        requestAnimationFrame(this.loop);
    }

    loop(now) {
        if (this.state === 'ended') return;

        // Clamp dt so a stalled frame never teleports items.
        const dt = Math.min(now - this.last, 50);
        this.last = now;

        if (this.state === 'playing') {
            this.elapsed += dt;
            const remaining = this.durationMs - this.elapsed;
            this.hud.setTime(remaining);

            if (remaining <= 0 || now - this.wallStart >= this.maxWallMs) {
                this.end();
                return;
            }

            const spawn = this.spawner.update(this.elapsed);
            if (spawn) this.spawnItem(spawn);

            for (const item of this.pool.items) {
                if (!item.active) continue;
                if (item.update(dt, this.w, this.h)) this.missed(item);
            }

            this.hud.setCombo(this.scorer.streak, Math.max(0, this.scorer.comboUntil - this.elapsed));
        }

        this.effects.update(dt);
        requestAnimationFrame(this.loop);
    }

    spawnItem({ ingredient, isCorrect, speed }) {
        const item = this.pool.acquire();
        if (!item) return;
        const size = this.itemSize * (0.9 + Math.random() * 0.2);
        const margin = size / 2 + 8;
        item.spawn({
            ingredient,
            isCorrect,
            size,
            x: margin + Math.random() * (this.w - margin * 2),
            y: -size,
            speed: speed * Math.max(this.scale, 0.6),
        });
    }

    record(item, result) {
        const event = { t: Math.round(this.elapsed), ingredient_id: item.ingredient.id, result };
        this.events.push(event);
        return this.scorer.apply(event);
    }

    missed(item) {
        const res = this.record(item, 'missed');
        if (res.delta < 0) this.hud.setScore(this.scorer.score);
        item.release();
    }

    catch(item) {
        item.state = 'flying';
        const res = this.record(item, 'caught');
        const { x, y } = item;

        if (res.correct) {
            this.audio.play('pop');
            item.el.classList.add('is-hit');
            this.effects.burst(x, y, item.ingredient.color, 14);
            this.hud.setScore(this.scorer.score);
            this.hud.setCounter(item.ingredient.id, this.scorer.collected.get(item.ingredient.id));

            if (res.comboStarted) {
                this.audio.play('combo');
                this.effects.floatText(this.w / 2, this.h * 0.35, `COMBO ×${this.config.rules.combo_multiplier}!`, 'combo');
            }
            this.flyToPizza(item);
        } else {
            this.audio.play('buzz');
            item.el.classList.add('is-wrong');
            this.effects.flash('bad');
            this.effects.shake(12);
            this.effects.floatText(x, y - item.size * 0.4, '✕', 'bad');
            this.effects.burst(x, y, '#E31837', 10, { speed: 260 });
            gsap.to(item.el, {
                scale: 0.2, autoAlpha: 0, rotate: '+=90', duration: 0.35, ease: 'back.in(2)',
                onComplete: () => { gsap.set(item.el, { clearProps: 'scale,rotate,opacity,visibility' }); item.release(); },
            });
        }
    }

    /** Curved flight from the tap point onto a reserved neat spot on the pizza. */
    flyToPizza(item) {
        const spot = this.pizza.pickSpot(item.ingredient);
        const from = { x: item.x, y: item.y };
        const ctrl = { x: (from.x + spot.stageX) / 2 + (Math.random() - 0.5) * 200, y: Math.min(from.y, spot.stageY) - 160 * Math.max(this.scale, 0.6) };
        const endScale = (this.pizza.toppingPx * spot.scale) / item.size;
        const state = { p: 0 };

        const tween = gsap.to(state, {
            p: 1,
            duration: window.PH?.reducedMotion ? 0.15 : 0.55,
            ease: 'power2.in',
            onUpdate: () => {
                const t = state.p;
                const u = 1 - t;
                item.x = u * u * from.x + 2 * u * t * ctrl.x + t * t * spot.stageX;
                item.y = u * u * from.y + 2 * u * t * ctrl.y + t * t * spot.stageY;
                item.rot += 9;
                item.render(1 + (endScale - 1) * t);
            },
            onComplete: () => {
                this.flights.delete(tween);
                this.pizza.place(item.ingredient, spot);
                this.audio.play('land');
                this.effects.burst(spot.stageX, spot.stageY, '#FFE08A', 8, { speed: 160, gravity: 300, size: 3 });
                item.release();
            },
        });
        this.flights.add(tween);
    }

    pause() {
        if (this.state !== 'playing') return;
        this.state = 'paused';
        this.showOverlay('paused');
    }

    resume() {
        if (this.state !== 'paused') return;
        this.hideOverlay();
        this.last = performance.now();
        this.state = 'playing';
    }

    async end() {
        if (this.state === 'ended') return;
        this.state = 'ended';
        this.audio.play('timeup');
        this.hud.setTime(0);

        // Let in-flight toppings land so the layout is complete.
        this.flights.forEach((t) => t.progress(1));

        for (const item of this.pool.items) {
            if (item.active && item.state !== 'flying') {
                gsap.to(item.el, { autoAlpha: 0, duration: 0.3, onComplete: () => { gsap.set(item.el, { clearProps: 'opacity,visibility' }); item.release(); } });
            }
        }

        const finalScore = this.scorer.finalize();
        this.showOverlay('timeup', {
            score: finalScore,
            bonus: this.scorer.bonus ? this.config.rules.all_toppings_bonus : 0,
        });
        if (this.scorer.bonus) this.effects.burst(this.w / 2, this.h / 2, '#F6B425', 60, { speed: 600 });

        const minShow = new Promise((r) => setTimeout(r, 2200));
        try {
            const [{ data }] = await Promise.all([
                window.axios.post(this.finishUrl, {
                    events: this.events,
                    layout: this.pizza.exportLayout(),
                }),
                minShow,
            ]);
            window.PH.navigate(data.redirect);
        } catch (error) {
            this.fail(error);
        }
    }

    fail(error) {
        this.state = 'ended';
        const message = error?.response?.data?.message || 'Something went wrong. Please try again.';
        this.showOverlay('error', { message });
    }

    // ------------------------------------------------------------------
    // Overlays (ready / paused / timeup / error) — markup lives in the view
    // ------------------------------------------------------------------
    showOverlay(name, data = {}) {
        this.overlay.querySelectorAll('[data-panel]').forEach((p) => { p.hidden = p.dataset.panel !== name; });
        const panel = this.overlay.querySelector(`[data-panel="${name}"]`);
        Object.entries(data).forEach(([key, value]) => {
            panel?.querySelectorAll(`[data-bind="${key}"]`).forEach((el) => { el.textContent = value; });
        });
        panel?.querySelectorAll('[data-if]').forEach((el) => { el.hidden = !data[el.dataset.if]; });

        gsap.killTweensOf(this.overlay);
        gsap.set(this.overlay, { autoAlpha: 1 });
        if (panel && !window.PH?.reducedMotion) {
            gsap.fromTo(panel, { scale: 0.6, autoAlpha: 0 }, { scale: 1, autoAlpha: 1, duration: 0.45, ease: 'back.out(2)' });
        }
    }

    hideOverlay() {
        gsap.to(this.overlay, { autoAlpha: 0, duration: 0.25 });
    }
}
