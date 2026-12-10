<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\Ingredient;
use App\Models\Pizza;
use App\Models\Player;
use App\Models\Voucher;
use App\Services\LeaderboardService;
use App\Services\SettingsService;
use App\Services\VoucherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Phase 5: result, leaderboard, play limits, vouchers, kiosk reset.
 */
class ResultLeaderboardTest extends TestCase
{
    use RefreshDatabase;

    private Pizza $pizza;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        // These tests cover the full receipt -> bake -> result flow; the
        // below-cut-off "game over" path is covered in WinnerTest.
        app(\App\Services\SettingsService::class)->set('win_enabled', false);
        $this->pizza = Pizza::where('slug', 'margherita')->firstOrFail();
    }

    private function set(string $key, mixed $value): void
    {
        app(SettingsService::class)->set($key, $value);
    }

    /** A finished round for another player, created directly. */
    private function score(string $name, string $mobile, int $score, ?Carbon $at = null, float $accuracy = 80): GameSession
    {
        $player = Player::firstOrCreate(['mobile' => $mobile], ['name' => $name, 'consent_terms' => true]);

        return $player->gameSessions()->create([
            'pizza_id' => $this->pizza->id,
            'status' => GameSession::STATUS_BAKED,
            'started_at' => ($at ?? now())->copy()->subMinute(),
            'finished_at' => $at ?? now(),
            'score' => $score,
            'accuracy' => $accuracy,
        ]);
    }

    /** Register in this browser and play a real round worth 20 points (tomato ×2). */
    private function playOwnRound(string $mobile = '0771112223'): GameSession
    {
        $this->post('/register', ['name' => 'Kasun Silva', 'mobile' => $mobile, 'consent_terms' => '1']);
        $this->post('/choose', ['pizza_id' => $this->pizza->id]);
        $session = GameSession::latest('id')->firstOrFail();

        $this->postJson(route('api.game.start', $session))->assertOk();
        $this->travel(60)->seconds();
        $tomato = Ingredient::where('slug', 'tomato')->value('id');
        $this->postJson(route('api.game.finish', $session), [
            'events' => [
                ['t' => 1000, 'ingredient_id' => $tomato, 'result' => 'caught'],
                ['t' => 2000, 'ingredient_id' => $tomato, 'result' => 'caught'],
            ],
            'layout' => [],
        ])->assertOk();

        return $session->fresh();
    }

    // ------------------------------------------------------- leaderboard

    public function test_leaderboard_keeps_best_score_per_player(): void
    {
        $this->score('Amaya', '0710000001', 300);
        $this->score('Amaya', '0710000001', 500);
        $this->score('Dilan', '0710000002', 400);

        $rows = app(LeaderboardService::class)->rows('today');

        $this->assertSame(['Amaya', 'Dilan'], array_column($rows, 'name'));
        $this->assertSame([500, 400], array_column($rows, 'score'));
        $this->assertSame([1, 2], array_column($rows, 'position'));
        $this->assertSame('071****001', $rows[0]['mobile']);
    }

    public function test_tied_scores_share_a_position_matching_rank(): void
    {
        $this->score('A', '0710000050', 900);
        $this->score('B', '0710000051', 850, now()->subMinutes(3));
        $c = $this->score('C', '0710000052', 850, now()->subMinutes(2));
        $this->score('D', '0710000053', 100);

        $board = app(LeaderboardService::class);
        $this->assertSame([1, 2, 2, 4], array_column($board->rows('today'), 'position'));
        $this->assertSame(2, $board->rank($c));
    }

    public function test_today_uses_booth_timezone_and_all_time_includes_history(): void
    {
        $this->travelTo(Carbon::parse('2026-11-25 12:00', 'Asia/Colombo'));
        $this->score('Old', '0710000003', 900, now()->subDays(2));
        // 00:30 local today = 19:00 UTC yesterday: still "today" at the booth.
        $this->score('Early', '0710000004', 100, Carbon::parse('2026-11-25 00:30', 'Asia/Colombo'));

        $board = app(LeaderboardService::class);
        $this->assertSame(['Early'], array_column($board->rows('today'), 'name'));
        $this->assertSame(['Old', 'Early'], array_column($board->rows('all'), 'name'));
    }

    public function test_hidden_and_unfinished_sessions_are_excluded(): void
    {
        $this->score('Hidden', '0710000005', 999)->update(['leaderboard_hidden' => true]);
        $this->score('Shown', '0710000006', 50);
        Player::create(['name' => 'Midround', 'mobile' => '0710000007', 'consent_terms' => true])
            ->gameSessions()->create(['status' => GameSession::STATUS_STARTED, 'score' => 0]);

        $this->assertSame(['Shown'], array_column(app(LeaderboardService::class)->rows('today'), 'name'));
    }

    public function test_leaderboard_size_setting_limits_rows(): void
    {
        foreach (range(1, 6) as $i) {
            $this->score("P{$i}", '07100001'.str_pad((string) $i, 2, '0', STR_PAD_LEFT), $i * 10);
        }
        $this->set('leaderboard_size', 4);

        $this->assertCount(4, app(LeaderboardService::class)->rows('today'));
    }

    public function test_public_leaderboard_page_and_json_hide_full_mobiles(): void
    {
        $this->score('Amaya', '0712345567', 500);

        $this->get('/leaderboard')->assertOk()->assertSee('Amaya')->assertSee('071****567')->assertDontSee('0712345567');
        $this->get('/leaderboard?screen=1')->assertOk()->assertSee('is-big-screen', false);

        $this->getJson('/leaderboard/data')
            ->assertOk()
            ->assertJsonPath('today.0.name', 'Amaya')
            ->assertJsonPath('today.0.mobile', '071****567')
            ->assertJsonMissing(['mobile' => '0712345567']);
    }

    // ------------------------------------------------------------ result

    public function test_result_shows_score_stars_and_rank(): void
    {
        $this->score('Top', '0710000010', 500);
        $this->score('Low', '0710000011', 5);
        $session = $this->playOwnRound();

        $res = $this->get(route('result', $session))->assertOk()
            ->assertSee('Great job, Kasun!')
            ->assertSee('data-score="20"', false)
            ->assertSee('#2')
            ->assertDontSee('(you)')
            ->assertSee('077****223');

        $this->assertSame(2, app(LeaderboardService::class)->rank($session));
        $res->assertSee('qr-box', false)->assertSee('<svg', false);  // QR to the public result page
    }

    public function test_star_rating_by_accuracy(): void
    {
        $board = app(LeaderboardService::class);

        $this->assertSame(3, $board->stars($this->score('A', '0710000020', 1, null, 92)));
        $this->assertSame(2, $board->stars($this->score('B', '0710000021', 1, null, 50)));
        $this->assertSame(1, $board->stars($this->score('C', '0710000022', 1, null, 49.9)));
    }

    public function test_result_requires_completed_round_and_owner(): void
    {
        $session = $this->playOwnRound();
        $this->flushSession();

        $this->get(route('result', $session))->assertRedirect(route('landing'));
    }

    public function test_share_page_is_public_and_hides_mobile(): void
    {
        $session = $this->playOwnRound();
        $this->flushSession();

        $this->get(route('share', $session))->assertOk()
            ->assertSee('Kasun')
            ->assertDontSee('Silva')
            ->assertDontSee('077****223')
            ->assertDontSee('0771112223');

        $session->update(['leaderboard_hidden' => true]);
        $this->get(route('share', $session))->assertNotFound();
    }

    // -------------------------------------------------------- play again

    public function test_play_again_opens_new_session_for_same_player(): void
    {
        $session = $this->playOwnRound();

        $this->post(route('play-again', $session))->assertRedirect(route('choose'));

        $this->assertSame(2, GameSession::where('player_id', $session->player_id)->count());
        $this->get('/choose')->assertOk()->assertSee('Kasun');
    }

    public function test_play_again_respects_daily_limit(): void
    {
        $this->set('max_plays_per_day', 1);
        $session = $this->playOwnRound();

        $this->get(route('result', $session))->assertOk()->assertDontSee(route('play-again', $session), false);
        $this->post(route('play-again', $session))
            ->assertRedirect(route('result', $session))
            ->assertSessionHas('flash');
        $this->assertSame(1, GameSession::where('player_id', $session->player_id)->count());
    }

    public function test_play_again_blocked_when_replay_disabled(): void
    {
        $this->set('allow_replay_same_mobile', false);
        $session = $this->playOwnRound();

        $this->post(route('play-again', $session))->assertRedirect(route('result', $session));
        // Re-registering with the same mobile is blocked as well.
        $this->post('/register', ['name' => 'Kasun', 'mobile' => '0771112223', 'consent_terms' => '1'])
            ->assertSessionHasErrors('mobile');
    }

    public function test_kiosk_reset_forgets_player(): void
    {
        $session = $this->playOwnRound();

        $this->get(route('kiosk.reset'))->assertRedirect(route('landing'));
        $this->get(route('result', $session))->assertRedirect(route('landing'));
        $this->get('/choose')->assertRedirect(route('register'));
    }

    public function test_idle_reset_enabled_only_on_kiosk_screens(): void
    {
        $this->get('/register')->assertSee('data-idle="on"', false)->assertSee('resetUrl', false);
        $this->get('/')->assertSee('data-idle="off"', false);
        $this->get('/leaderboard')->assertSee('data-idle="off"', false);
    }

    // ---------------------------------------------------------- vouchers

    public function test_voucher_awarded_once_when_score_reaches_threshold(): void
    {
        $this->set('vouchers_enabled', true);
        $this->set('voucher_threshold', 20);
        app(VoucherService::class)->generate(3);

        $session = $this->playOwnRound();
        $code = Voucher::whereNotNull('game_session_id')->value('code');

        $this->get(route('result', $session))->assertOk()->assertSee('You won a voucher!')->assertSee($code);
        // Reload: same code, no second voucher.
        $this->get(route('result', $session))->assertSee($code);
        $this->assertSame(1, Voucher::whereNotNull('game_session_id')->count());
    }

    public function test_one_voucher_per_player(): void
    {
        $this->set('vouchers_enabled', true);
        $this->set('voucher_threshold', 10);
        app(VoucherService::class)->generate(5);

        $first = $this->score('Amaya', '0710000030', 100);
        $second = $this->score('Amaya', '0710000030', 200);
        $vouchers = app(VoucherService::class);

        $this->assertSame('new', $vouchers->claim($first)['status']);
        $again = $vouchers->claim($second);
        $this->assertSame('already_rewarded', $again['status']);
        $this->assertSame($first->fresh()->voucher->code, $again['voucher']->code);
        $this->assertSame(1, Voucher::whereNotNull('game_session_id')->count());
    }

    public function test_voucher_below_threshold_sold_out_and_disabled(): void
    {
        $vouchers = app(VoucherService::class);
        $low = $this->score('Low', '0710000040', 10);
        $this->assertSame('not_eligible', $vouchers->claim($low)['status']); // disabled

        $this->set('vouchers_enabled', true);
        $this->set('voucher_threshold', 50);
        $this->assertSame('not_eligible', $vouchers->claim($low)['status']);

        $high = $this->score('High', '0710000041', 80);
        $this->assertSame('sold_out', $vouchers->claim($high)['status']);
    }

    public function test_voucher_generate_command_and_import(): void
    {
        $this->artisan('vouchers:generate', ['count' => 25, '--prefix' => 'xm'])->assertSuccessful();
        $this->assertSame(25, Voucher::count());
        $this->assertMatchesRegularExpression('/^XM-[A-Z2-9]{4}-[A-Z2-9]{4}$/', Voucher::value('code'));

        $added = app(VoucherService::class)->import(['abc-1', ' ABC-1 ', '', 'abc-2']);
        $this->assertSame(2, $added);
    }
}
