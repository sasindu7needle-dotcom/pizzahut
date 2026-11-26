<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\Pizza;
use App\Models\Player;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 2: landing -> register -> choose -> prepare.
 */
class PlayerFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function validPlayer(array $overrides = []): array
    {
        return array_merge([
            'name' => '  Nimal   Silva ',
            'mobile' => '071 234 5678',
            'email' => 'Nimal@Example.com',
            'age_group' => '25–34',
            'city' => 'Kandy',
            'consent_terms' => '1',
            'consent_marketing' => '1',
        ], $overrides);
    }

    public function test_landing_shows_hero_scoring_and_start(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Catch the right')
            ->assertSee('+10')
            ->assertSee(route('register'), false)
            ->assertSee('assets/ingredients/pepperoni.svg', false);
    }

    public function test_registration_page_renders(): void
    {
        $this->get('/register')->assertOk()->assertSee('Mobile number');
    }

    public function test_player_can_register_and_is_sent_to_choose(): void
    {
        $this->post('/register', $this->validPlayer())->assertRedirect('/choose');

        $player = Player::firstOrFail();
        $this->assertSame('Nimal Silva', $player->name);
        $this->assertSame('0712345678', $player->mobile);
        $this->assertSame('nimal@example.com', $player->email);
        $this->assertTrue($player->consent_marketing);

        $session = GameSession::firstOrFail();
        $this->assertSame(GameSession::STATUS_REGISTERED, $session->status);
        $this->assertNull($session->pizza_id);
    }

    public function test_registration_validation(): void
    {
        $this->post('/register', $this->validPlayer(['mobile' => '12345', 'consent_terms' => null, 'name' => '']))
            ->assertSessionHasErrors(['mobile', 'consent_terms', 'name']);

        $this->post('/register', $this->validPlayer(['email' => 'not-an-email']))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('players', 0);
    }

    public function test_same_mobile_reuses_player_record(): void
    {
        $this->post('/register', $this->validPlayer());
        $this->post('/register', $this->validPlayer(['name' => 'Nimal S']));

        $this->assertDatabaseCount('players', 1);
        $this->assertDatabaseCount('game_sessions', 2);
        $this->assertSame('Nimal S', Player::first()->name);
    }

    public function test_replay_can_be_disabled(): void
    {
        app(SettingsService::class)->set('allow_replay_same_mobile', false);

        $this->post('/register', $this->validPlayer());
        GameSession::first()->update(['status' => GameSession::STATUS_FINISHED, 'finished_at' => now()]);

        $this->post('/register', $this->validPlayer())->assertSessionHasErrors('mobile');
    }

    public function test_max_plays_per_day(): void
    {
        app(SettingsService::class)->set('max_plays_per_day', 1);

        $this->post('/register', $this->validPlayer());
        GameSession::first()->update(['status' => GameSession::STATUS_STARTED, 'started_at' => now()]);

        $this->post('/register', $this->validPlayer())->assertSessionHasErrors('mobile');
    }

    public function test_choose_requires_registration(): void
    {
        $this->get('/choose')->assertRedirect('/register');
    }

    public function test_choose_lists_active_pizzas_and_stores_choice(): void
    {
        Pizza::where('slug', 'margherita')->update(['is_active' => false]);
        $this->post('/register', $this->validPlayer());

        $this->get('/choose')
            ->assertOk()
            ->assertSee('Hi Nimal!')
            ->assertSee('Pepperoni Delight')
            ->assertDontSee('Margherita');

        $pizza = Pizza::where('slug', 'chicken-bbq')->first();
        $session = GameSession::first();

        $this->post('/choose', ['pizza_id' => $pizza->id])
            ->assertRedirect(route('prepare', $session));

        $this->assertSame($pizza->id, $session->fresh()->pizza_id);
    }

    public function test_cannot_choose_inactive_pizza(): void
    {
        $this->post('/register', $this->validPlayer());
        $inactive = Pizza::first();
        $inactive->update(['is_active' => false]);

        $this->post('/choose', ['pizza_id' => $inactive->id])->assertSessionHasErrors('pizza_id');
    }

    public function test_prepare_shows_recipe_with_counts(): void
    {
        $this->post('/register', $this->validPlayer());
        $pizza = Pizza::where('slug', 'pepperoni-delight')->first();
        $this->post('/choose', ['pizza_id' => $pizza->id]);
        $session = GameSession::first();

        $this->get(route('prepare', $session))
            ->assertOk()
            ->assertSee('Memorise these toppings!')
            ->assertSee('Pepperoni')
            ->assertSee('×4')
            ->assertSee('Avoid these!')
            ->assertSee($session->uuid, false); // play URL is embedded (JSON-escaped) in the Alpine config
    }

    public function test_prepare_redirects_to_choose_without_pizza(): void
    {
        $this->post('/register', $this->validPlayer());

        $this->get(route('prepare', GameSession::first()))->assertRedirect('/choose');
    }

    public function test_session_pages_are_owner_only(): void
    {
        $this->post('/register', $this->validPlayer());
        $this->post('/choose', ['pizza_id' => Pizza::first()->id]);
        $session = GameSession::first();

        // A different browser (fresh session) cannot open it.
        $this->flushSession();
        $this->get(route('prepare', $session))->assertRedirect('/');
        $this->get(route('play', $session))->assertRedirect('/');
    }
}
