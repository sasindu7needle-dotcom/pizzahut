import { OvenScene } from '../oven/OvenScene';

/** Boot the oven cinematic on the bake screen (element with [data-oven]). */
export function bootOven() {
    const root = document.querySelector('[data-oven]');
    if (!root) return;

    const scene = new OvenScene(root, JSON.parse(root.dataset.oven));
    window.PH.oven = scene;

    // Let the page-reveal wipe clear first.
    setTimeout(() => scene.start(), 850);
}
