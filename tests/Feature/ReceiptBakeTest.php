<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\Ingredient;
use App\Models\Pizza;
use App\Services\ReceiptBuilder;
use App\View\Components\PizzaRender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 4: order receipt, "Bake my pizza", oven cinematic, result hand-off.
 */
class ReceiptBakeTest extends TestCase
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

        $this->post('/register', ['name' => 'Nimal Perera', 'mobile' => '0712345567', 'consent_terms' => '1']);
        $this->post('/choose', ['pizza_id' => $this->pizza->id]);
        $this->session = GameSession::firstOrFail();
    }

    private function id(string $slug): int
    {
        return Ingredient::where('slug', $slug)->value('id');
    }

    private function playRound(): void
    {
        $this->postJson(route('api.game.start', $this->session))->assertOk();
        $this->travel(60)->seconds();

        $tomato = $this->id('tomato');
        $this->postJson(route('api.game.finish', $this->session), [
            'events' => [
                ['t' => 1000, 'ingredient_id' => $tomato, 'result' => 'caught'],
                ['t' => 2000, 'ingredient_id' => $tomato, 'result' => 'caught'],
                ['t' => 3000, 'ingredient_id' => $this->id('sock'), 'result' => 'caught'],
                ['t' => 4000, 'ingredient_id' => $this->id('sock'), 'result' => 'caught'],
                ['t' => 5000, 'ingredient_id' => $this->id('candy'), 'result' => 'caught'],
            ],
            'layout' => [
                ['ingredient_id' => $tomato, 'x' => 0.25, 'y' => -0.5, 'rot' => 30, 'scale' => 1],
                ['ingredient_id' => $tomato, 'x' => -0.4, 'y' => 0.1, 'rot' => 90, 'scale' => 1.1],
            ],
        ])->assertOk();

        $this->session->refresh();
    }

    public function test_receipt_requires_a_finished_round(): void
    {
        $this->get(route('receipt', $this->session))->assertRedirect(route('landing'));
    }

    public function test_receipt_shows_order_details(): void
    {
        $this->playRound();

        $this->get(route('receipt', $this->session))
            ->assertOk()
            ->assertSee($this->session->short_code)
            ->assertSee('Nimal Perera')
            ->assertSee('071****567')
            ->assertDontSee('0712345567')
            ->assertSee('Margherita')
            ->assertSee('Thank you for playing with Pizza Hut!')
            ->assertSee('Bake my pizza')
            ->assertSee(route('bake.start', $this->session), false);
    }

    public function test_receipt_lines_come_from_the_event_log(): void
    {
        $this->playRound();

        $receipt = app(ReceiptBuilder::class)->build($this->session);
        $toppings = collect($receipt['toppings'])->keyBy(fn ($r) => $r['ingredient']->slug);

        $this->assertSame(2, $toppings['tomato']['count']);
        $this->assertSame(4, $toppings['tomato']['required']);
        $this->assertFalse($toppings['tomato']['done']);
        $this->assertSame(0, $toppings['cheese']['count']);

        $wrong = collect($receipt['wrong'])->mapWithKeys(fn ($r) => [$r['ingredient']->slug => $r['count']]);
        $this->assertSame(['sock' => 2, 'candy' => 1], $wrong->all());
        $this->assertSame(3, $receipt['wrong_total']);
    }

    public function test_pizza_render_uses_saved_layout(): void
    {
        $this->playRound();
        $pizza = $this->session->pizza()->with('ingredients')->first();

        $render = new PizzaRender(pizza: $pizza, layout: $this->session->pizza_layout);

        $this->assertCount(2, $render->placed);
        // x = 100 + 0.25 * 82 - 30 / 2
        $this->assertEqualsWithDelta(105.5, $render->placed[0]['x'], 0.01);
        $this->assertEqualsWithDelta(44.0, $render->placed[0]['y'], 0.01);
        $this->assertEqualsWithDelta(33.0, $render->placed[1]['size'], 0.01);
    }

    public function test_bake_marks_session_baked_and_plays_oven(): void
    {
        $this->playRound();

        $this->post(route('bake.start', $this->session))->assertRedirect(route('bake', $this->session));
        $this->assertSame(GameSession::STATUS_BAKED, $this->session->fresh()->status);

        $this->get(route('bake', $this->session))
            ->assertOk()
            ->assertSee('data-oven', false)
            ->assertSee('Margherita')
            ->assertSee('Melting the cheese', false);
    }

    public function test_oven_url_before_baking_returns_to_receipt(): void
    {
        $this->playRound();

        // Visiting the oven URL directly before baking goes back to the receipt.
        $this->get(route('bake', $this->session))->assertRedirect(route('receipt', $this->session));
        $this->assertSame(GameSession::STATUS_FINISHED, $this->session->fresh()->status);
    }

    public function test_cannot_bake_unfinished_round(): void
    {
        $this->post(route('bake.start', $this->session))->assertRedirect(route('landing'));
        $this->assertSame(GameSession::STATUS_REGISTERED, $this->session->fresh()->status);
    }

    public function test_baking_twice_keeps_score(): void
    {
        $this->playRound();
        $score = $this->session->score;

        $this->post(route('bake.start', $this->session));
        $this->post(route('bake.start', $this->session))->assertRedirect(route('bake', $this->session));

        $fresh = $this->session->fresh();
        $this->assertSame(GameSession::STATUS_BAKED, $fresh->status);
        $this->assertSame($score, $fresh->score);
    }

    public function test_result_page_after_bake(): void
    {
        $this->playRound();
        $this->post(route('bake.start', $this->session));

        $this->get(route('result', $this->session))->assertOk()->assertSee((string) $this->session->score);
        // An old play URL now lands on the result.
        $this->get(route('play', $this->session))->assertRedirect(route('result', $this->session));
    }

    public function test_bake_and_result_are_owner_only(): void
    {
        $this->playRound();
        $this->flushSession();

        $this->post(route('bake.start', $this->session))->assertRedirect(route('landing'));
        $this->get(route('bake', $this->session))->assertRedirect(route('landing'));
        $this->get(route('result', $this->session))->assertRedirect(route('landing'));
    }

    public function test_skip_button_hidden_for_players_in_production(): void
    {
        config(['app.debug' => false]);
        $this->playRound();
        $this->post(route('bake.start', $this->session));

        $this->get(route('bake', $this->session))->assertOk()->assertDontSee('data-skip', false);
    }
}
