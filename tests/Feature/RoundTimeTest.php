<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\Pizza;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Admin-customisable round time ("N-second pizza challenge").
 */
class RoundTimeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::factory()->admin()->create();
    }

    private function newSession(): GameSession
    {
        $this->post('/register', ['name' => 'Ayesha', 'mobile' => '0771234567', 'consent_terms' => '1']);
        $this->post('/choose', ['pizza_id' => Pizza::where('slug', 'margherita')->value('id')]);

        return GameSession::latest('id')->firstOrFail();
    }

    public function test_admin_sets_round_time_and_landing_banner_follows(): void
    {
        $this->actingAs($this->admin)->get('/admin')->assertOk()->assertSee('Round time');

        $this->actingAs($this->admin)->from('/admin')
            ->put(route('admin.settings.round-time'), ['round_seconds' => 90])
            ->assertRedirect('/admin')->assertSessionHas('status');

        $this->assertSame(90, setting('round_duration'));
        auth()->logout();
        $this->get('/')->assertOk()->assertSee('90-second pizza challenge');
    }

    public function test_round_time_is_validated(): void
    {
        foreach ([5, 1000, 'abc', ''] as $bad) {
            $this->actingAs($this->admin)->put(route('admin.settings.round-time'), ['round_seconds' => $bad])
                ->assertSessionHasErrors('round_seconds');
        }
        $this->assertSame(60, setting('round_duration'));
    }

    public function test_short_round_shrinks_the_final_phase(): void
    {
        $this->actingAs($this->admin)->put(route('admin.settings.round-time'), ['round_seconds' => 15]);

        $this->assertSame(15, setting('round_duration'));
        $this->assertLessThan(15, setting('final_phase_seconds'));
    }

    public function test_players_cannot_change_round_time(): void
    {
        $this->put(route('admin.settings.round-time'), ['round_seconds' => 30])->assertRedirect();
        $this->assertSame(60, setting('round_duration'));
    }

    public function test_round_uses_custom_time_and_survives_a_mid_round_change(): void
    {
        $this->actingAs($this->admin)->put(route('admin.settings.round-time'), ['round_seconds' => 30]);
        auth()->logout();

        $session = $this->newSession();
        $this->postJson(route('api.game.start', $session))->assertOk()->assertJsonPath('config.duration', 30);
        $this->assertSame(30, $session->fresh()->round_duration);

        // Admin changes the time while this round is in play.
        app(\App\Services\SettingsService::class)->set('round_duration', 120);

        $this->travel(31)->seconds();
        $this->postJson(route('api.game.finish', $session), ['events' => [], 'layout' => []])->assertOk();
        $this->assertSame(GameSession::STATUS_FINISHED, $session->fresh()->status);
    }
}
