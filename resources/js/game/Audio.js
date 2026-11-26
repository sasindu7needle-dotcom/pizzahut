/**
 * Game sounds.
 *
 * Every sound is synthesised with the Web Audio API, so the game works with
 * zero audio files. If a file exists in public/assets/sounds/{name}.(mp3|ogg|wav)
 * the server passes its URL in and it is used instead — drop in licensed
 * audio later without touching code.
 *
 * Respects the header mute toggle (Alpine store "sound").
 */
export class GameAudio {
    /** @param {Record<string,string>} files name => url of optional real audio files */
    constructor(files = {}) {
        this.files = files;
        this.buffers = new Map();
        this.ctx = null;
        this.master = null;
        this.enabled = window.Alpine?.store('sound')?.on ?? true;

        window.addEventListener('ph:sound', (e) => { this.enabled = e.detail.on; });

        // Browsers only allow audio after a user gesture — unlock on first touch.
        const unlock = () => { this.context()?.resume?.(); };
        window.addEventListener('pointerdown', unlock, { once: true, capture: true });
        window.addEventListener('keydown', unlock, { once: true, capture: true });
    }

    context() {
        if (this.ctx) return this.ctx;
        const Ctx = window.AudioContext || window.webkitAudioContext;
        if (!Ctx) return null;

        this.ctx = new Ctx();
        this.master = this.ctx.createGain();
        this.master.gain.value = 0.55;
        this.master.connect(this.ctx.destination);
        this.loadFiles();
        return this.ctx;
    }

    async loadFiles() {
        await Promise.all(Object.entries(this.files).map(async ([name, url]) => {
            try {
                const res = await fetch(url);
                const data = await res.arrayBuffer();
                this.buffers.set(name, await this.ctx.decodeAudioData(data));
            } catch { /* fall back to synth */ }
        }));
    }

    play(name) {
        if (!this.enabled) return;
        const ctx = this.context();
        if (!ctx || ctx.state === 'closed') return;
        if (ctx.state === 'suspended') ctx.resume();

        const buffer = this.buffers.get(name);
        if (buffer) {
            const src = ctx.createBufferSource();
            src.buffer = buffer;
            src.connect(this.master);
            src.start();
            return;
        }

        this.synth[name]?.call(this, ctx, ctx.currentTime);
    }

    // ---- synth helpers -------------------------------------------------
    tone(ctx, t, { type = 'sine', from, to = from, dur = 0.15, gain = 0.4, delay = 0 }) {
        const osc = ctx.createOscillator();
        const g = ctx.createGain();
        const start = t + delay;
        osc.type = type;
        osc.frequency.setValueAtTime(from, start);
        osc.frequency.exponentialRampToValueAtTime(Math.max(to, 1), start + dur);
        g.gain.setValueAtTime(0.0001, start);
        g.gain.exponentialRampToValueAtTime(gain, start + 0.01);
        g.gain.exponentialRampToValueAtTime(0.0001, start + dur);
        osc.connect(g).connect(this.master);
        osc.start(start);
        osc.stop(start + dur + 0.02);
    }

    noise(ctx, t, { dur = 0.4, gain = 0.3, filter = 'bandpass', from = 800, to = 3000, q = 1, delay = 0 }) {
        const len = Math.floor(ctx.sampleRate * dur);
        const buffer = ctx.createBuffer(1, len, ctx.sampleRate);
        const data = buffer.getChannelData(0);
        for (let i = 0; i < len; i++) data[i] = Math.random() * 2 - 1;

        const src = ctx.createBufferSource();
        const f = ctx.createBiquadFilter();
        const g = ctx.createGain();
        const start = t + delay;
        src.buffer = buffer;
        f.type = filter;
        f.Q.value = q;
        f.frequency.setValueAtTime(from, start);
        f.frequency.exponentialRampToValueAtTime(to, start + dur);
        g.gain.setValueAtTime(0.0001, start);
        g.gain.exponentialRampToValueAtTime(gain, start + dur * 0.2);
        g.gain.exponentialRampToValueAtTime(0.0001, start + dur);
        src.connect(f).connect(g).connect(this.master);
        src.start(start);
    }

    synth = {
        pop(ctx, t) {
            this.tone(ctx, t, { type: 'sine', from: 420, to: 980, dur: 0.12, gain: 0.5 });
            this.tone(ctx, t, { type: 'triangle', from: 1400, to: 1800, dur: 0.06, gain: 0.15, delay: 0.03 });
        },
        buzz(ctx, t) {
            this.tone(ctx, t, { type: 'square', from: 150, to: 90, dur: 0.32, gain: 0.25 });
            this.tone(ctx, t, { type: 'sawtooth', from: 110, to: 70, dur: 0.32, gain: 0.15 });
        },
        tick(ctx, t) {
            this.tone(ctx, t, { type: 'square', from: 1800, to: 1200, dur: 0.04, gain: 0.18 });
        },
        combo(ctx, t) {
            [523, 659, 784, 1047].forEach((f, i) => this.tone(ctx, t, { type: 'triangle', from: f, dur: 0.14, gain: 0.3, delay: i * 0.06 }));
        },
        land(ctx, t) {
            this.tone(ctx, t, { type: 'sine', from: 220, to: 120, dur: 0.1, gain: 0.25 });
        },
        timeup(ctx, t) {
            [784, 659, 523, 392].forEach((f, i) => this.tone(ctx, t, { type: 'square', from: f, dur: 0.18, gain: 0.18, delay: i * 0.12 }));
        },
        ding(ctx, t) {
            this.tone(ctx, t, { type: 'sine', from: 1318, dur: 1.2, gain: 0.4 });
            this.tone(ctx, t, { type: 'sine', from: 1976, dur: 0.9, gain: 0.18, delay: 0.01 });
        },
        whoosh(ctx, t) {
            this.noise(ctx, t, { dur: 0.6, gain: 0.35, from: 300, to: 2400, q: 0.8 });
        },
        crackle(ctx, t) {
            for (let i = 0; i < 10; i++) {
                this.noise(ctx, t, { dur: 0.05, gain: 0.12 + Math.random() * 0.1, filter: 'highpass', from: 2000, to: 4000, delay: Math.random() * 1.2 });
            }
        },
        cheer(ctx, t) {
            this.noise(ctx, t, { dur: 1.6, gain: 0.25, from: 600, to: 1800, q: 0.5 });
            [523, 659, 784].forEach((f) => this.tone(ctx, t, { type: 'triangle', from: f, dur: 0.8, gain: 0.12, delay: 0.1 }));
        },
    };
}
