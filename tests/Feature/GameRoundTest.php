<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\Ingredient;
use App\Models\Pizza;
use App\Services\ScoreCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 3: start/finish API, server-side scoring and anti-cheat.
 */
class GameRoundTest extends TestCase
{
    use RefreshDatabase;

    private Pizza $pizza;

    private GameSession $session;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        // These tests cover the full receipt -> bake -> result flow; the
        // below-cut-off "game over" path is covered in WinnerTest.
        app(\App\Services\SettingsService::class)->set('win_enabled', false);

        // Margherita: tomato ×4, cheese ×5, olive ×3
        $this->pizza = Pizza::where('slug', 'margherita')->firstOrFail();

        $this->post('/register', ['name' => 'Ayesha', 'mobile' => '0771234567', 'consent_terms' => '1']);
        $this->post('/choose', ['pizza_id' => $this->pizza->id]);
        $this->session = GameSession::firstOrFail();
    }

    private function id(string $slug): int
    {
        return Ingredient::where('slug', $slug)->value('id');
    }

    private function start(): void
    {
        $this->postJson(route('api.game.start', $this->session))->assertOk();
    }

    private function finish(array $events, array $layout = [])
    {
        return $this->postJson(route('api.game.finish', $this->session), compact('events', 'layout'));
    }

    // ---------------------------------------------------------------- start

    public function test_start_marks_session_and_returns_config(): void
    {
        $res = $this->postJson(route('api.game.start', $this->session))
            ->assertOk()
            ->assertJsonPath('config.duration', 60)
            ->assertJsonCount(3, 'config.recipe')
            ->assertJsonPath('config.rules.points_correct', 10);

        $this->assertNotEmpty($res->json('config.distractors'));
        $this->assertSame(GameSession::STATUS_STARTED, $this->session->fresh()->status);
        $this->assertNotNull($this->session->fresh()->started_at);
    }

    public function test_start_only_once(): void
    {
        $this->start();
        $this->postJson(route('api.game.start', $this->session))->assertStatus(409);
    }

    public function test_api_is_owner_only(): void
    {
        $this->flushSession();
        $this->postJson(route('api.game.start', $this->session))->assertForbidden();
    }

    public function test_play_page_cannot_be_reloaded_mid_round(): void
    {
        $this->get(route('play', $this->session))->assertOk()->assertSee('data-game', false);
        $this->start();
        $this->get(route('play', $this->session))->assertRedirect('/');
    }

    // --------------------------------------------------------------- finish

    public function test_server_recalculates_score_and_stores_layout(): void
    {
        $this->start();
        $this->travel(60)->seconds();

        $tomato = $this->id('tomato');
        $choc = $this->id('chocolate');

        $res = $this->finish([
            ['t' => 1000, 'ingredient_id' => $tomato, 'result' => 'caught'],   // +10
            ['t' => 2000, 'ingredient_id' => $tomato, 'result' => 'caught'],   // +10
            ['t' => 3000, 'ingredient_id' => $choc, 'result' => 'caught'],     // -5
            ['t' => 4000, 'ingredient_id' => $choc, 'result' => 'missed'],     // distractor miss: nothing
        ], [
            ['ingredient_id' => $tomato, 'x' => 0.2, 'y' => -0.3, 'rot' => 40, 'scale' => 1],
            ['ingredient_id' => $tomato, 'x' => 3, 'y' => 0, 'rot' => 10, 'scale' => 1],   // invalid x -> 422? no: between -1.5..1.5
        ]);

        $res->assertStatus(422); // x=3 fails shape validation

        $res = $this->finish([
            ['t' => 1000, 'ingredient_id' => $tomato, 'result' => 'caught'],
            ['t' => 2000, 'ingredient_id' => $tomato, 'result' => 'caught'],
            ['t' => 3000, 'ingredient_id' => $choc, 'result' => 'caught'],
            ['t' => 4000, 'ingredient_id' => $choc, 'result' => 'missed'],
        ], [
            ['ingredient_id' => $tomato, 'x' => 0.2, 'y' => -0.3, 'rot' => 40, 'scale' => 1],
            ['ingredient_id' => $tomato, 'x' => 1.2, 'y' => 0, 'rot' => 10, 'scale' => 1],    // clamped onto sauce
            ['ingredient_id' => $tomato, 'x' => 0, 'y' => 0, 'rot' => 0, 'scale' => 1],       // only 2 caught -> dropped
            ['ingredient_id' => $choc, 'x' => 0, 'y' => 0, 'rot' => 0, 'scale' => 1],         // not in recipe -> dropped
        ]);

        $res->assertOk()
            ->assertJsonPath('score', 15)
            ->assertJsonPath('correct', 2)
            ->assertJsonPath('wrong', 1)
            ->assertJsonPath('redirect', route('receipt', $this->session));

        $s = $this->session->fresh();
        $this->assertSame(GameSession::STATUS_FINISHED, $s->status);
        $this->assertSame(15, $s->score);
        $this->assertEquals(66.67, (float) $s->accuracy);
        $this->assertCount(2, $s->pizza_layout);
        $this->assertEquals(1.0, $s->pizza_layout[1]['x']);
        $this->assertCount(4, $s->events);
    }

    public function test_client_cannot_send_a_score(): void
    {
        $this->start();
        $this->travel(60)->seconds();

        $this->postJson(route('api.game.finish', $this->session), [
            'events' => [], 'layout' => [], 'score' => 99999,
        ])->assertOk()->assertJsonPath('score', 0);
    }

    public function test_finish_rejected_when_too_early(): void
    {
        $this->start();
        $this->travel(30)->seconds();

        $this->finish([])->assertStatus(422)->assertJsonPath('message', 'Round submitted too early.');
        $this->assertSame(GameSession::STATUS_STARTED, $this->session->fresh()->status);
    }

    public function test_finish_rejected_when_too_late(): void
    {
        $this->start();
        $this->travel(75)->seconds();

        $this->finish([])->assertStatus(422)->assertJsonPath('message', 'Round submitted too late.');
    }

    public function test_finish_only_once(): void
    {
        $this->start();
        $this->travel(60)->seconds();

        $this->finish([])->assertOk();
        $this->finish([])->assertStatus(409);
    }

    public function test_finish_requires_started_round(): void
    {
        $this->finish([])->assertStatus(409);
    }

    public function test_unknown_ingredient_rejected(): void
    {
        $this->start();
        $this->travel(60)->seconds();

        $this->finish([['t' => 100, 'ingredient_id' => 999999, 'result' => 'caught']])->assertStatus(422);
    }

    public function test_implausible_event_count_rejected(): void
    {
        $this->start();
        $this->travel(60)->seconds();

        // 60s / 450ms ≈ 134 spawns max; send 300 catches.
        $events = array_map(fn ($i) => ['t' => $i * 100, 'ingredient_id' => $this->id('cheese'), 'result' => 'caught'], range(1, 300));

        $this->finish($events)->assertStatus(422)->assertJsonPath('message', 'Event log is not plausible.');
    }

    public function test_receipt_requires_finished_round(): void
    {
        $this->get(route('receipt', $this->session))->assertRedirect('/');

        $this->start();
        $this->travel(60)->seconds();
        $this->finish([]);

        $this->get(route('receipt', $this->session))->assertOk()->assertSee($this->session->short_code);
    }

    // ------------------------------------------------------ score calculator

    private function rules(array $overrides = []): array
    {
        return array_merge([
            'points_correct' => 10, 'points_wrong' => 5, 'missed_penalty' => 0,
            'combo_threshold' => 3, 'combo_multiplier' => 2, 'combo_duration' => 5,
            'all_toppings_bonus' => 50,
        ], $overrides);
    }

    public function test_combo_doubles_points_after_three_in_a_row(): void
    {
        $calc = new ScoreCalculator;
        $c = fn ($t) => ['t' => $t, 'ingredient_id' => 1, 'result' => 'caught'];

        // 3 correct (10+10+10) start combo at t=3000 -> next two within 5s are x2 (20+20)
        $r = $calc->calculate([$c(1000), $c(2000), $c(3000), $c(4000), $c(7900)], [1 => 99], $this->rules());
        $this->assertSame(70, $r['score']);
        $this->assertSame(5, $r['best_combo']);

        // combo expired after 5s
        $r = $calc->calculate([$c(1000), $c(2000), $c(3000), $c(8100)], [1 => 99], $this->rules());
        $this->assertSame(40, $r['score']);
    }

    public function test_wrong_catch_resets_combo_and_score_floor_is_zero(): void
    {
        $calc = new ScoreCalculator;
        $events = [
            ['t' => 100, 'ingredient_id' => 2, 'result' => 'caught'],   // wrong: 0 (floor)
            ['t' => 200, 'ingredient_id' => 1, 'result' => 'caught'],   // 10
            ['t' => 300, 'ingredient_id' => 1, 'result' => 'caught'],   // 20
            ['t' => 400, 'ingredient_id' => 1, 'result' => 'caught'],   // 30, combo on
            ['t' => 500, 'ingredient_id' => 2, 'result' => 'caught'],   // 25, combo off
            ['t' => 600, 'ingredient_id' => 1, 'result' => 'caught'],   // 35 (no x2)
        ];

        $r = $calc->calculate($events, [1 => 99], $this->rules());
        $this->assertSame(35, $r['score']);
        $this->assertSame(2, $r['wrong']);
    }

    public function test_full_recipe_bonus_and_missed_penalty(): void
    {
        $calc = new ScoreCalculator;
        $events = [
            ['t' => 100, 'ingredient_id' => 1, 'result' => 'caught'],
            ['t' => 9000, 'ingredient_id' => 2, 'result' => 'caught'],
            ['t' => 9500, 'ingredient_id' => 1, 'result' => 'missed'],
        ];

        $r = $calc->calculate($events, [1 => 1, 2 => 1], $this->rules(['missed_penalty' => 3]));
        $this->assertTrue($r['bonus']);
        $this->assertSame(10 + 10 - 3 + 50, $r['score']);
        $this->assertSame(1, $r['missed']);
    }
}
