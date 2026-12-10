<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\Ingredient;
use App\Models\Pizza;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 7: the master prompt's "Definition of done", checked end to end.
 */
class DefinitionOfDoneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        // These tests cover the full receipt -> bake -> result flow; the
        // below-cut-off "game over" path is covered in WinnerTest.
        app(\App\Services\SettingsService::class)->set('win_enabled', false);
    }

    /** register → choose → prepare → play → finish → receipt → bake → result → leaderboard */
    public function test_full_flow_end_to_end(): void
    {
        $pizza = Pizza::where('slug', 'margherita')->firstOrFail();   // tomato ×4, cheese ×5, olive ×3
        $id = fn ($slug) => Ingredient::where('slug', $slug)->value('id');

        $this->get('/')->assertOk()->assertSee(route('register'), false);
        $this->get('/register')->assertOk();
        $this->post('/register', ['name' => 'Ishara Fernando', 'mobile' => '0779876543', 'consent_terms' => '1'])
            ->assertRedirect(route('choose'));
        $this->get('/choose')->assertOk()->assertSee('Margherita');

        $session = GameSession::firstOrFail();
        $this->post('/choose', ['pizza_id' => $pizza->id])->assertRedirect(route('prepare', $session));
        $this->get(route('prepare', $session))->assertOk();
        $this->get(route('play', $session))->assertOk()->assertSee('data-game', false);

        $this->postJson(route('api.game.start', $session))->assertOk();
        $this->travel(61)->seconds();

        // Every required topping (bonus) + one wrong item. Positions are the player's.
        $events = [];
        $layout = [];
        $t = 500;
        foreach (['tomato' => 4, 'cheese' => 5, 'olive' => 3] as $slug => $n) {
            for ($i = 0; $i < $n; $i++) {
                $events[] = ['t' => $t += 900, 'ingredient_id' => $id($slug), 'result' => 'caught'];
                $layout[] = ['ingredient_id' => $id($slug), 'x' => round(-0.6 + count($layout) * 0.1, 2), 'y' => round(0.5 - count($layout) * 0.08, 2), 'rot' => count($layout) * 25, 'scale' => 1];
            }
        }
        $events[] = ['t' => $t += 900, 'ingredient_id' => $id('sock'), 'result' => 'caught'];

        $finish = $this->postJson(route('api.game.finish', $session), [
            'events' => $events, 'layout' => $layout, 'score' => 999999,   // client score is ignored
        ])->assertOk();

        // 12 correct; combo ×2 kicks in after 3 in a row (5s window, 0.9s apart) + 50 bonus − 5 wrong.
        $session->refresh();
        $this->assertSame($finish->json('score'), $session->score);
        $this->assertTrue($session->bonus_awarded);
        $this->assertSame(12, $session->correct_count);
        $this->assertSame(1, $session->wrong_count);
        $this->assertLessThan(999999, $session->score);

        $this->get(route('receipt', $session))->assertOk()->assertSee($session->short_code)->assertSee('Ishara Fernando');
        $this->post(route('bake.start', $session))->assertRedirect(route('bake', $session));
        $this->get(route('bake', $session))->assertOk();
        $this->get(route('result', $session))->assertOk()->assertSee('Great job, Ishara!');
        $this->get('/leaderboard')->assertOk()->assertSee('Ishara')->assertSee('077****543');
    }

    /** "The baked pizza shown after the oven has exactly the toppings and positions the player placed." */
    public function test_baked_pizza_keeps_exact_toppings_and_positions(): void
    {
        $pizza = Pizza::where('slug', 'margherita')->firstOrFail();
        $tomato = Ingredient::where('slug', 'tomato')->first();
        $this->post('/register', ['name' => 'Ishara', 'mobile' => '0779876543', 'consent_terms' => '1']);
        $this->post('/choose', ['pizza_id' => $pizza->id]);
        $session = GameSession::firstOrFail();

        $this->postJson(route('api.game.start', $session));
        $this->travel(60)->seconds();
        $this->postJson(route('api.game.finish', $session), [
            'events' => [
                ['t' => 1000, 'ingredient_id' => $tomato->id, 'result' => 'caught'],
                ['t' => 2000, 'ingredient_id' => $tomato->id, 'result' => 'caught'],
            ],
            'layout' => [
                ['ingredient_id' => $tomato->id, 'x' => 0.5, 'y' => -0.25, 'rot' => 33, 'scale' => 1.2],
                ['ingredient_id' => $tomato->id, 'x' => -0.75, 'y' => 0.1, 'rot' => 270, 'scale' => 0.9],
            ],
        ])->assertOk();
        $this->post(route('bake.start', $session));

        // SVG units: x = 100 + x·82 − size/2, size = 30·scale (same maths as the game's Pizza.js).
        $expected = [
            'x="123" y="61.5" width="36" height="36"',   // 0.5, −0.25, ×1.2
            'x="25" y="94.7" width="27" height="27"',      // −0.75, 0.1, ×0.9
        ];

        foreach ([route('receipt', $session), route('bake', $session), route('result', $session)] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            foreach ($expected as $attrs) {
                $this->assertStringContainsString($attrs, $html, "Topping position missing on {$url}");
            }
            $this->assertStringContainsString('rotate(33 141 79.5)', $html);
        }

        // The oven renders the same layout twice: raw, then baked.
        $bake = $this->get(route('bake', $session))->getContent();
        $this->assertSame(2, substr_count($bake, $expected[0]));
    }

    /** Branding on every public screen: title, header, footer, logo (or labelled placeholder). */
    public function test_branding_on_every_public_screen(): void
    {
        $brand = function (string $url) {
            $this->get($url)->assertOk()
                ->assertSee('Pizza Hut | Digital Game', false)            // <title>
                ->assertSee('PLAY. CHOOSE.', false)                         // header tagline
                ->assertSee('© Pizza Hut. All rights reserved.', false)     // footer
                ->assertSee('Pizza Hut logo placeholder', false);           // labelled placeholder (never a fake logo)
        };

        // Each screen is checked while it is the current step of the flow.
        $brand('/');
        $brand('/register');
        $this->post('/register', ['name' => 'Ishara', 'mobile' => '0779876543', 'consent_terms' => '1']);
        $brand('/choose');
        $session = GameSession::firstOrFail();
        $this->post('/choose', ['pizza_id' => Pizza::first()->id]);
        $brand(route('prepare', $session));
        $brand(route('play', $session));

        $this->postJson(route('api.game.start', $session));
        $this->travel(60)->seconds();
        $this->postJson(route('api.game.finish', $session), ['events' => [], 'layout' => []]);
        $brand(route('receipt', $session));
        $this->post(route('bake.start', $session));
        $brand(route('bake', $session));
        $brand(route('result', $session));
        $brand(route('share', $session));
        $brand('/leaderboard');
    }

    public function test_security_headers_and_robots(): void
    {
        $this->get('/')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $robots = file_get_contents(public_path('robots.txt'));
        $this->assertStringContainsString('Disallow: /admin', $robots);
        $this->assertStringContainsString('Disallow: /share/', $robots);
    }

    public function test_fonts_are_self_hosted_by_default(): void
    {
        $this->get('/')->assertOk()->assertDontSee('fonts.googleapis.com', false);
        $this->assertStringContainsString('@fontsource/bangers', file_get_contents(resource_path('css/app.css')));
    }
}
