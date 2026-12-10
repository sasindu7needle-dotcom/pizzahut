import { gsap } from 'gsap';
import { GameAudio } from '../game/Audio';
import { Embers } from './Embers';
import { confetti } from '../core/confetti';

/**
 * The oven cinematic — one GSAP timeline:
 *
 *   intro    raw pizza rises into view on the peel, camera eases in
 *   load     peel slides the pizza into the oven mouth (perspective), whoosh
 *   close    iron door swings shut, fire flares
 *   bake     progress ring 0→100%, status messages, fire/embers intensify,
 *            raw → baked crossfade happens behind the door
 *   ding     DING!, door swings open
 *   reveal   peel pulls the baked pizza out to the centre, steam, confetti,
 *            "YOUR … IS READY!" — then auto-continue (or tap) to the result
 *   win      (score >= win cut-off only) "YOU WIN!" stamp + extra-slice card
 *
 * Stage maths: the stage is 1000×1100 units; the peel is 420 units square
 * centred at (500, 880). GSAP xPercent/yPercent are relative to the peel's
 * own size, so  unitsToPercent(u) = u / 420 * 100.
 */
const PEEL = 420;
const BASE_Y = 880;
const pct = (units) => (units / PEEL) * 100;

const POSE = {
    foreground: { yPercent: -50, scale: 1, rotationX: 24 },
    hidden: { yPercent: -50 + pct(380), scale: 0.9, rotationX: 30 },
    inside: { yPercent: -50 + pct(610 - BASE_Y), scale: 0.5, rotationX: 62 },
    mouth: { yPercent: -50 + pct(640 - BASE_Y), scale: 0.56, rotationX: 55 },
    final: { yPercent: -50 + pct(600 - BASE_Y), scale: 1.12, rotationX: 0 },
};

export class OvenScene {
    constructor(root, options) {
        this.root = root;
        this.options = options;
        this.reduced = !!window.PH?.reducedMotion;
        this.audio = new GameAudio(options.sounds ?? {});
        this.done = false;
        // score >= admin win cut-off (decided server-side)
        this.winner = !!options.winner && !!root.querySelector('[data-win]');

        const $ = (sel) => root.querySelector(sel);
        this.el = {
            camera: $('[data-camera]'),
            stage: $('[data-stage]'),
            peel: $('[data-peel]'),
            handle: $('[data-peel-handle]'),
            raw: $('[data-pizza-raw]'),
            baked: $('[data-pizza-baked]'),
            steam: $('[data-steam]'),
            door: $('[data-door]'),
            fireBack: $('[data-fire-back]'),
            fireSlot: $('[data-fire-slot]'),
            lipGlow: $('[data-lip-glow]'),
            heat: $('[data-heat]'),
            dim: $('[data-dim]'),
            panel: $('[data-bake-panel]'),
            ring: $('[data-ring]'),
            percent: $('[data-percent]'),
            status: $('[data-status]'),
            ding: $('[data-ding]'),
            ready: $('[data-ready]'),
            cont: $('[data-continue]'),
            win: $('[data-win]'),
            winTitle: $('[data-win-title]'),
            winReward: $('[data-win-reward]'),
            winSlice: $('[data-win-slice]'),
            skip: $('[data-skip]'),
        };

        this.embers = new Embers($('[data-embers]'), this.reduced);
        this.layout();
        window.addEventListener('resize', () => this.layout());

        this.el.skip?.addEventListener('click', (e) => { e.stopPropagation(); this.finish(); });
    }

    /** Stage-unit point → px relative to the scene. */
    point(ux, uy) {
        const s = this.el.stage.getBoundingClientRect();
        const r = this.root.getBoundingClientRect();
        return { x: s.left - r.left + (ux / 1000) * s.width, y: s.top - r.top + (uy / 1100) * s.height, unit: s.width / 1000 };
    }

    layout() {
        this.embers.resize();
        const mouth = this.point(500, 600);
        const slot = this.point(500, 838);
        const chimney = this.point(500, 40);
        this.embers.setSources([
            { x: mouth.x, y: mouth.y + 60 * mouth.unit, w: 340 * mouth.unit },
            { x: slot.x, y: slot.y, w: 260 * slot.unit },
            { x: chimney.x, y: chimney.y, w: 90 * chimney.unit },
        ]);
        gsap.set(this.el.camera, { transformOrigin: `${mouth.x}px ${mouth.y}px` });
    }

    start() {
        const { peel, door } = this.el;
        gsap.set(peel, { xPercent: -50, x: 0, y: 0, transformPerspective: 1100, zIndex: 30, ...POSE.foreground });
        gsap.set(door, { scaleX: 0, autoAlpha: 0, transformOrigin: '0% 50%' });
        gsap.set([this.el.fireBack, this.el.fireSlot], { transformOrigin: '50% 100%' });

        this.embers.start();
        this.tl = this.reduced ? this.reducedTimeline() : this.fullTimeline();
    }

    fullTimeline() {
        const e = this.el;
        const B = this.options.bakeSeconds;
        const messages = this.options.messages;
        const ring = { p: 0 };
        const tl = gsap.timeline({ defaults: { ease: 'power2.inOut' } });

        // ---- intro
        tl.from(e.peel, { ...POSE.hidden, autoAlpha: 0, duration: 0.9, ease: 'power3.out' })
            .to(e.panel, { autoAlpha: 1, duration: 0.4 }, 0.3)
            .to(e.camera, { scale: 1.06, duration: 2.6, ease: 'sine.inOut' }, 0.2);

        // ---- load into the oven
        tl.addLabel('load', 1.3)
            .call(() => this.audio.play('whoosh'), null, 'load')
            .to(e.peel, { ...POSE.mouth, duration: 1.0, ease: 'power2.in' }, 'load')
            .to(e.handle, { autoAlpha: 0, duration: 0.35 }, 'load+=0.6')
            // the pizza now fits inside the mouth: move it behind the brick face
            .set(e.peel, { zIndex: 15 }, 'load+=1.0')
            .to(e.peel, { ...POSE.inside, duration: 0.45, ease: 'power2.out' }, 'load+=1.0')
            .to([e.fireBack, e.fireSlot], { scale: 1.55, duration: 0.18, yoyo: true, repeat: 1, ease: 'power1.out' }, 'load+=0.95')
            .to(e.heat, { opacity: 1, duration: 0.2, yoyo: true, repeat: 1 }, 'load+=0.95');

        // ---- close the door
        tl.addLabel('close', 'load+=1.55')
            .to(e.door, { autoAlpha: 1, scaleX: 1, duration: 0.5, ease: 'back.out(1.4)' }, 'close')
            .call(() => this.audio.play('land'), null, 'close+=0.45')
            .call(() => { e.status.textContent = messages[0]; }, null, 'close+=0.3');

        // ---- bake
        tl.addLabel('bake', 'close+=0.6')
            .to(ring, {
                p: 1,
                duration: B,
                ease: 'none',
                onUpdate: () => {
                    e.ring.style.strokeDashoffset = String(326.73 * (1 - ring.p));
                    e.percent.textContent = Math.round(ring.p * 100);
                },
            }, 'bake')
            .to([e.fireBack, e.fireSlot], { scale: 1.35, duration: B, ease: 'power1.in' }, 'bake')
            .to(this.embers, { intensity: 3.6, duration: B, ease: 'power1.in' }, 'bake')
            .to(e.heat, { opacity: 0.95, duration: 0.6, yoyo: true, repeat: Math.max(1, Math.floor(B / 0.6) - 1), ease: 'sine.inOut' }, 'bake')
            .to(e.lipGlow, { opacity: 1, duration: B * 0.5, yoyo: true, repeat: 1, ease: 'sine.inOut' }, 'bake')
            .to(e.camera, { scale: 1.1, duration: B, ease: 'sine.inOut' }, 'bake')
            // raw -> baked happens behind the closed door
            .to(e.baked, { opacity: 1, duration: B * 0.4, ease: 'none' }, `bake+=${B * 0.3}`)
            .to(e.raw, { opacity: 0, duration: B * 0.4, ease: 'none' }, `bake+=${B * 0.3}`);

        messages.forEach((msg, i) => {
            if (i === 0) return;
            tl.call(() => this.swapStatus(msg), null, `bake+=${(B * i) / messages.length}`);
        });
        for (let t = 0; t < B; t += 1.15) {
            tl.call(() => this.audio.play('crackle'), null, `bake+=${t}`);
        }

        // ---- ding + open
        tl.addLabel('ding', `bake+=${B}`)
            .call(() => { this.audio.play('ding'); this.swapStatus('Done! 🎉'); }, null, 'ding')
            .fromTo(e.ding, { autoAlpha: 0, scale: 0.3, rotate: -12 }, { autoAlpha: 1, scale: 1, rotate: -4, duration: 0.45, ease: 'back.out(2.5)' }, 'ding')
            .to(e.door, { scaleX: 0, duration: 0.45, ease: 'power2.in' }, 'ding+=0.35')
            .set(e.door, { autoAlpha: 0 }, 'ding+=0.8')
            .to([e.fireBack, e.fireSlot], { scale: 1, duration: 0.8 }, 'ding+=0.4')
            .to(this.embers, { intensity: 1.2, duration: 1.2 }, 'ding+=0.4');

        // ---- pull out & reveal
        tl.addLabel('reveal', 'ding+=0.85')
            .set(e.peel, { zIndex: 30 }, 'reveal')
            .call(() => this.audio.play('whoosh'), null, 'reveal')
            .to(e.peel, { ...POSE.final, duration: 1.25, ease: 'power3.out' }, 'reveal')
            .to(e.handle, { autoAlpha: 1, duration: 0.4 }, 'reveal+=0.2')
            .to(e.camera, { scale: 1, duration: 1.2, ease: 'power2.out' }, 'reveal')
            .to(e.dim, { opacity: 1, duration: 0.9 }, 'reveal+=0.2')
            .to([e.panel, e.ding], { autoAlpha: 0, duration: 0.4 }, 'reveal+=0.1')
            .to(e.heat, { opacity: 0.6, duration: 0.6 }, 'reveal')
            .addLabel('landed', 'reveal+=1.25')
            .to(e.peel, { scale: POSE.final.scale * 1.05, duration: 0.14, yoyo: true, repeat: 1, ease: 'power1.out' }, 'landed')
            .to(e.steam, { autoAlpha: 1, duration: 0.6 }, 'landed')
            .call(() => this.celebrate(), null, 'landed')
            .fromTo(e.ready, { autoAlpha: 0, y: -40, scale: 0.7 }, { autoAlpha: 1, y: 0, scale: 1, duration: 0.6, ease: 'back.out(2)' }, 'landed+=0.1')
            .to(e.cont, { autoAlpha: 1, duration: 0.4 }, this.winner ? 'landed+=2.4' : 'landed+=0.8')
            // winners: don't let an early tap skip the WIN reveal
            .call(() => this.awaitContinue(this.winner ? 6 : 3), null, this.winner ? 'landed+=1.8' : 'landed+=0.2');

        if (this.winner) this.addWinReveal(tl, 'landed+=0.9');

        return tl;
    }

    /** Short fade version for prefers-reduced-motion. */
    reducedTimeline() {
        const e = this.el;
        gsap.set(e.peel, { ...POSE.final, zIndex: 30 });
        gsap.set(e.dim, { opacity: 1 });

        return gsap.timeline()
            .to(e.panel, { autoAlpha: 1, duration: 0.2 })
            .call(() => { e.status.textContent = this.options.messages[0]; })
            .to({}, { duration: 0.8 })
            .call(() => {
                e.ring.style.strokeDashoffset = '0';
                e.percent.textContent = '100';
                this.audio.play('ding');
            })
            .to(e.baked, { opacity: 1, duration: 0.6 })
            .to(e.raw, { opacity: 0, duration: 0.6 }, '<')
            .to(e.panel, { autoAlpha: 0, duration: 0.2 })
            .to(e.steam, { autoAlpha: 1, duration: 0.3 }, '<')
            .to([e.ready, e.cont, e.win].filter(Boolean), { autoAlpha: 1, duration: 0.3 })
            .call(() => this.awaitContinue(this.winner ? 7 : 3));
    }

    swapStatus(text) {
        const el = this.el.status;
        gsap.to(el, {
            autoAlpha: 0, y: -8, duration: 0.18,
            onComplete: () => {
                el.textContent = text;
                gsap.fromTo(el, { autoAlpha: 0, y: 8 }, { autoAlpha: 1, y: 0, duration: 0.22 });
            },
        });
    }

    celebrate() {
        this.audio.play('cheer');
        const r = this.el.peel.getBoundingClientRect();
        confetti({ x: (r.left + r.width / 2) / window.innerWidth, y: (r.top + r.height * 0.4) / window.innerHeight, count: 170 });
        setTimeout(() => confetti({ x: 0.15, y: 0.9, count: 70, spread: 0.6 }), 250);
        setTimeout(() => confetti({ x: 0.85, y: 0.9, count: 70, spread: 0.6 }), 400);

        // the finished pizza turns slowly on the peel
        gsap.to([this.el.raw, this.el.baked], { rotation: '+=360', duration: 40, ease: 'none', repeat: -1 });
    }

    /** "YOU WIN!" stamp + extra-slice reward card, after the pizza lands. */
    addWinReveal(tl, at) {
        const e = this.el;
        tl.set(e.win, { autoAlpha: 1 }, at)
            .call(() => {
                this.audio.play('cheer');
                confetti({ x: 0.5, y: 0.25, count: 220, spread: 1 });
            }, null, at)
            .fromTo(e.winTitle,
                { autoAlpha: 0, scale: 2.6, rotate: -14 },
                { autoAlpha: 1, scale: 1, rotate: -6, duration: 0.55, ease: 'back.out(2.2)' }, at)
            .fromTo(e.winReward,
                { autoAlpha: 0, y: 60, scale: 0.8 },
                { autoAlpha: 1, y: 0, scale: 1, duration: 0.6, ease: 'elastic.out(1, 0.6)' }, `${at}+=0.45`)
            .fromTo(e.winSlice,
                { rotate: -40, scale: 0.4 },
                { rotate: 8, scale: 1, duration: 0.7, ease: 'back.out(3)' }, `${at}+=0.55`)
            // gentle pulse runs outside the timeline so the timeline stays finite
            .call(() => gsap.to(e.winTitle, { scale: 1.06, duration: 0.6, yoyo: true, repeat: -1, ease: 'sine.inOut' }), null, `${at}+=0.6`);
    }

    /** After the reveal: tap anywhere, or wait `seconds`, to see the result. */
    awaitContinue(seconds) {
        this.root.addEventListener('pointerdown', () => this.finish(), { once: true });
        this.timer = setTimeout(() => this.finish(), seconds * 1000);
    }

    finish() {
        if (this.done) return;
        this.done = true;
        clearTimeout(this.timer);
        this.tl?.pause();
        window.PH.navigate(this.options.resultUrl);
    }
}
