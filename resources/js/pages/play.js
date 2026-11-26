import { Game } from '../game/Game';

/** Boot the game on the play screen (element with [data-game]). */
export function bootGame() {
    const root = document.querySelector('[data-game]');
    if (!root) return;

    const game = new Game(root, JSON.parse(root.dataset.game));
    window.PH.game = game;

    // Give the page-reveal wipe time to clear before the clock starts.
    setTimeout(() => game.start(), 900);
}
