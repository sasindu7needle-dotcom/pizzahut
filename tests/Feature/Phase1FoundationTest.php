<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\Pizza;
use App\Models\Player;
use App\Models\User;
use App\Services\SettingsService;
use App\Support\MobileMask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase1FoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Explicit: the in-memory DB may already be migrated by earlier test classes.
        $this->seed();
    }

    public function test_seed_data_is_present(): void
    {
        $this->assertSame(4, Pizza::count());
        $this->assertDatabaseCount('ingredients', 16);
        $this->assertSame(5, Pizza::where('slug', 'pepperoni-delight')->first()->ingredients()->count());
        $this->assertTrue(User::where('email', 'admin@example.com')->first()->isAdmin());
    }

    public function test_landing_page_is_pizza_hut_branded(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<title>Pizza Hut | Digital Game</title>', false)
            ->assertSee('PLAY. CHOOSE.')
            ->assertSee('TOP IT!')
            ->assertSee('© Pizza Hut. All rights reserved.')
            // Official files not supplied yet -> labelled placeholder, never a fake logo.
            ->assertSee('Pizza Hut logo placeholder');
    }

    public function test_settings_fall_back_to_config_and_can_be_overridden(): void
    {
        $settings = app(SettingsService::class);

        $this->assertSame(60, $settings->get('round_duration'));
        $this->assertTrue($settings->get('sound_on'));

        $settings->set('round_duration', 45);
        $this->assertSame(45, setting('round_duration'));
    }

    public function test_game_session_gets_uuid_and_short_code(): void
    {
        $player = Player::create(['name' => 'Kasun Perera', 'mobile' => '0712345567', 'consent_terms' => true]);
        $session = $player->gameSessions()->create(['pizza_id' => Pizza::first()->id]);

        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $session->uuid);
        $this->assertMatchesRegularExpression('/^PH-[A-Z2-9]{5}$/', $session->short_code);
        $this->assertSame(GameSession::STATUS_REGISTERED, $session->fresh()->status);
        $this->assertSame('Kasun', $player->display_name);
    }

    public function test_mobile_masking(): void
    {
        $this->assertSame('071****567', MobileMask::mask('0712345567'));
    }

    public function test_admin_area_requires_admin(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');

        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk();
    }

    public function test_public_admin_signup_is_disabled(): void
    {
        $this->get('/admin/register')->assertNotFound();
    }
}
