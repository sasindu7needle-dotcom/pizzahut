/**
 * One falling sprite. Instances are POOLED (created once, reused) so the
 * game never creates/destroys DOM nodes during play.
 *
 * Rendering uses only transform: translate3d(...) rotate(...) -> GPU
 * composited, no layout work in the frame loop.
 */
export class Item {
    constructor(layer, index) {
        this.index = index;
        this.el = document.createElement('div');
        this.el.className = 'game-item';
        this.el.dataset.index = String(index);
        this.el.setAttribute('aria-hidden', 'true');

        this.trail = document.createElement('span');
        this.trail.className = 'game-item-trail';

        this.img = document.createElement('img');
        this.img.draggable = false;
        this.img.alt = '';

        this.el.append(this.trail, this.img);
        layer.appendChild(this.el);

        this.active = false;
        this.reset();
    }

    reset() {
        this.ingredient = null;
        this.isCorrect = false;
        this.x = 0;           // centre, stage px
        this.y = 0;
        this.size = 100;
        this.speed = 0;       // px/s
        this.drift = 0;       // px/s sideways
        this.rot = 0;
        this.rotSpeed = 0;    // deg/s
        this.state = 'idle';  // falling | dragging | flying | dying | idle
        this.pointerId = null;
    }

    spawn({ ingredient, isCorrect, x, y, size, speed }) {
        this.reset();
        this.ingredient = ingredient;
        this.isCorrect = isCorrect;
        this.x = x;
        this.y = y;
        this.size = size;
        this.speed = speed;
        this.drift = (Math.random() - 0.5) * speed * 0.18;
        this.rot = Math.random() * 360;
        this.rotSpeed = (Math.random() - 0.5) * 160;
        this.state = 'falling';
        this.active = true;

        if (this.img.getAttribute('src') !== ingredient.icon) this.img.src = ingredient.icon;
        this.el.style.width = `${size}px`;
        this.el.style.height = `${size}px`;
        this.el.style.setProperty('--trail', `${Math.min(1, speed / 500)}`);
        this.el.classList.remove('is-hit', 'is-wrong', 'is-grabbed');
        this.el.style.opacity = '1';
        this.el.style.visibility = 'visible';
        this.render();
    }

    /** Advance physics; returns true when it left the bottom of the stage. */
    update(dt, stageW, stageH) {
        if (this.state !== 'falling') return false;

        const s = dt / 1000;
        this.y += this.speed * s;
        this.x += this.drift * s;
        this.rot += this.rotSpeed * s;

        const half = this.size / 2;
        if (this.x < half || this.x > stageW - half) this.drift *= -1;

        this.render();
        return this.y - half > stageH;
    }

    render(scale = 1) {
        const half = this.size / 2;
        this.el.style.transform =
            `translate3d(${this.x - half}px, ${this.y - half}px, 0) rotate(${this.rot}deg) scale(${scale})`;
    }

    release() {
        this.active = false;
        this.state = 'idle';
        this.el.style.visibility = 'hidden';
        this.el.style.transform = 'translate3d(-9999px,-9999px,0)';
    }
}

/** Fixed-size pool of Items. */
export class ItemPool {
    constructor(layer, size = 40) {
        this.items = Array.from({ length: size }, (_, i) => new Item(layer, i));
        this.items.forEach((item) => item.release());
    }

    acquire() {
        return this.items.find((i) => !i.active) ?? null;
    }

    byElement(el) {
        const node = el?.closest?.('.game-item');
        return node ? this.items[Number(node.dataset.index)] : null;
    }

    get active() {
        return this.items.filter((i) => i.active);
    }
}
