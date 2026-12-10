<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\Ingredient;
use App\Models\Pizza;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Winning cut-off: score >= win_threshold shows "YOU WIN!" + the extra
 * slice reward after the bake, and on the result screen.
 */
class WinnerTest extends TestCase
{
    use RefreshDatabase;

    private GameSession $session;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $pizza = Pizza::where('slug', 'margherita')->firstOrFail();
        $this->post('/register', ['name' => 'Nimal Perera', 'mobile' => '0712345567', 'consent_terms' => '1']);
        $this->post('/choose', ['pizza_id' => $pizza->id]);
        $this->session = GameSession::firstOrFail();

        $this->postJson(route('api.game.start', $this->session))->assertOk();
        $this->travel(60)->seconds();
        $tomato = Ingredient::where('slug', 'tomato')->value('id');
        $this->postJson(route('api.game.finish', $this->session), [
            'events' => [['t' => 1000, 'ingredient_id' => $tomato, 'result' => 'caught']],
        ])->assertOk();

        $this->session->refresh();
    }

    /** Winners (and everyone when the feature is off) continue to the oven. */
    private function bake(): void
    {
        $this->post(route('bake.start', $this->session));
        $this->session->refresh();
    }

    private function cutoff(int $threshold, bool $enabled = true): void
    {
        $settings = app(SettingsService::class);
        $settings->set('win_threshold', $threshold);
        $settings->set('win_enabled', $enabled);
        $settings->set('win_reward', '1 extra pizza slice');
    }

    public function test_score_at_or_above_cutoff_is_a_winner(): void
    {
        $this->cutoff($this->session->score);
        $this->assertTrue($this->session->isWinner());

        $this->cutoff($this->session->score + 1);
        $this->assertFalse($this->session->isWinner());
    }

    public function test_bake_shows_win_and_extra_slice_for_winner(): void
    {
        $this->cutoff(0);
        $this->bake();

        $this->get(route('bake', $this->session))
            ->assertOk()
            ->assertSee('YOU WIN!')
            ->assertSee('+ 1 extra pizza slice')
            ->assertSee('"winner":true', false);

        $this->get(route('result', $this->session))
            ->assertOk()
            ->assertSee('You win')
            ->assertSee('+ 1 extra pizza slice');
    }

    public function test_below_cutoff_ends_on_game_over_screen(): void
    {
        $this->cutoff($this->session->score + 50);

        $this->get(route('game-over', $this->session))
            ->assertOk()
            ->assertSee('Nice try')
            ->assertSee('Play again')
            ->assertDontSee('YOU WIN!');

        // Receipt, oven and result are skipped for a round below the cut-off.
        $this->get(route('receipt', $this->session))->assertRedirect(route('game-over', $this->session));
        $this->get(route('bake', $this->session))->assertRedirect(route('game-over', $this->session));
        $this->get(route('result', $this->session))->assertRedirect(route('game-over', $this->session));
    }

    public function test_finish_sends_a_low_score_straight_to_game_over(): void
    {
        $this->cutoff(1000);

        $pizza = Pizza::where('slug', 'margherita')->firstOrFail();
        $this->post(route('play-again', $this->session))->assertRedirect(route('choose'));
        $this->post('/choose', ['pizza_id' => $pizza->id]);
        $next = GameSession::latest('id')->firstOrFail();

        $this->postJson(route('api.game.start', $next))->assertOk();
        $this->travel(60)->seconds();
        $this->postJson(route('api.game.finish', $next), ['events' => []])
            ->assertOk()
            ->assertJsonPath('redirect', route('game-over', $next));

        $this->post(route('bake.start', $next))->assertRedirect(route('game-over', $next));
    }

    public function test_winner_is_sent_away_from_game_over(): void
    {
        $this->cutoff(0);
        $this->bake();

        $this->get(route('game-over', $this->session))->assertRedirect(route('result', $this->session));
    }

    public function test_feature_can_be_switched_off(): void
    {
        $this->cutoff(0, enabled: false);
        $this->bake();

        $this->assertFalse($this->session->isWinner());
        $this->get(route('bake', $this->session))->assertOk()->assertDontSee('YOU WIN!');
        $this->get(route('result', $this->session))->assertOk();
        $this->get(route('game-over', $this->session))->assertRedirect(route('result', $this->session));
    }
}
