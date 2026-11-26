import { gsap } from 'gsap';
import { prefersReducedMotion } from './motion';

/**
 * Branded page transitions.
 *
 * The layout renders #ph-transition (a skewed Pizza Hut red wipe with the
 * logo + spinner) covering the page. On load we wipe it away and stagger in
 * every [data-animate] element. On internal navigation we wipe it back in,
 * then change location — so every screen change feels like one continuous
 * branded experience.
 *
 * Opt out per link with [data-no-transition].
 */

const overlay = () => document.getElementById('ph-transition');
let leaving = false;

/**
 * The CSS fail-safe animation (see app.css) would override GSAP's inline
 * styles once finished, so cancel it before we show the overlay again.
 */
function takeControl(el) {
    el.style.animation = 'none';
}

function revealPage() {
    const el = overlay();
    const reduced = prefersReducedMotion();
    const items = document.querySelectorAll('[data-animate]');

    if (!el) return;

    if (reduced) {
        gsap.to(el, { autoAlpha: 0, duration: 0.2 });
        gsap.set(items, { clearProps: 'all' });
        return;
    }

    const tl = gsap.timeline({ defaults: { ease: 'power3.inOut' } });

    tl.to(el.querySelector('.ph-transition-content'), { autoAlpha: 0, scale: 0.9, duration: 0.25 })
        .to(el.querySelectorAll('.ph-wipe, .ph-wipe-edge'), {
            xPercent: 130,
            duration: 0.6,
            stagger: 0.05,
        }, '<0.05')
        .set(el, { autoAlpha: 0 });

    if (items.length) {
        // Animate opacity only (not visibility) so content is tappable at
        // once — a quick kiosk tap must never hit an invisible element.
        tl.from(items, {
            y: 40,
            opacity: 0,
            duration: 0.6,
            stagger: 0.06,
            ease: 'back.out(1.6)',
            clearProps: 'transform,opacity',
        }, 0.15);
    }
}

/** Animate the wipe in, then go to `url`. */
export function navigate(url) {
    if (leaving) return;
    leaving = true;

    const el = overlay();
    if (!el || prefersReducedMotion()) {
        window.location.href = url;
        return;
    }

    const tl = gsap.timeline({
        defaults: { ease: 'power3.inOut' },
        onComplete: () => { window.location.href = url; },
    });

    takeControl(el);
    tl.set(el, { autoAlpha: 1 })
        .fromTo(el.querySelectorAll('.ph-wipe, .ph-wipe-edge'),
            { xPercent: -130 },
            { xPercent: 0, duration: 0.5, stagger: 0.04 })
        .fromTo(el.querySelector('.ph-transition-content'),
            { autoAlpha: 0, scale: 0.9 },
            { autoAlpha: 1, scale: 1, duration: 0.2 }, '-=0.15');
}

function isInternalLink(anchor, event) {
    if (!anchor || anchor.hasAttribute('data-no-transition')) return false;
    if (anchor.target && anchor.target !== '_self') return false;
    if (anchor.hasAttribute('download')) return false;
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return false;

    const url = new URL(anchor.href, window.location.href);
    if (url.origin !== window.location.origin) return false;
    // Same-page hash links scroll instead of transitioning.
    if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return false;

    return true;
}

export function initPageTransitions() {
    // Reveal as soon as fonts are ready (avoids a flash of fallback font),
    // but never wait longer than 700ms — the kiosk must feel instant.
    const ready = Promise.race([
        document.fonts?.ready ?? Promise.resolve(),
        new Promise((resolve) => setTimeout(resolve, 700)),
    ]);
    ready.then(revealPage);

    document.addEventListener('click', (event) => {
        const anchor = event.target.closest('a[href]');
        if (!isInternalLink(anchor, event)) return;

        event.preventDefault();
        navigate(anchor.href);
    });

    // Forms opt in with [data-transition]; the wipe plays while the request runs.
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!form.matches('form[data-transition]') || event.defaultPrevented) return;
        const el = overlay();
        if (!el || prefersReducedMotion()) return;

        takeControl(el);
        gsap.set(el, { autoAlpha: 1 });
        gsap.fromTo(el.querySelectorAll('.ph-wipe, .ph-wipe-edge'),
            { xPercent: -130 }, { xPercent: 0, duration: 0.45, stagger: 0.04, ease: 'power3.inOut' });
    });

    // Back/forward cache: page is restored with the overlay still covering.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            leaving = false;
            revealPage();
        }
    });
}
