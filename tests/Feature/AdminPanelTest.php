<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\Ingredient;
use App\Models\Pizza;
use App\Models\Player;
use App\Models\User;
use App\Models\Voucher;
use App\Services\VoucherService;
use App\Support\Csv;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Phase 6: admin dashboard, CRUDs, exports, leaderboard tools, settings, vouchers.
 */
class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('public');
        $this->admin = User::factory()->admin()->create();
    }

    private function played(string $name, string $mobile, int $score, array $extra = []): GameSession
    {
        $player = Player::firstOrCreate(['mobile' => $mobile], ['name' => $name, 'consent_terms' => true]);

        return $player->gameSessions()->create($extra + [
            'pizza_id' => Pizza::first()->id,
            'status' => GameSession::STATUS_BAKED,
            'started_at' => now()->subMinute(),
            'finished_at' => now(),
            'score' => $score,
            'accuracy' => 75,
        ]);
    }

    private function recipeInput(array $slugCounts): array
    {
        $recipe = [];
        foreach ($slugCounts as $slug => $count) {
            $recipe[Ingredient::where('slug', $slug)->value('id')] = ['selected' => '1', 'count' => $count];
        }

        return $recipe;
    }

    // -------------------------------------------------------------- access

    public function test_every_admin_page_requires_an_admin(): void
    {
        $pages = ['/admin', '/admin/pizzas', '/admin/ingredients', '/admin/players', '/admin/sessions',
            '/admin/leaderboard', '/admin/settings', '/admin/vouchers', '/admin/players/export'];

        $player = User::factory()->create();
        foreach ($pages as $url) {
            $this->get($url)->assertRedirect('/admin/login');
            $this->actingAs($player)->get($url)->assertForbidden();
            auth()->logout();
        }
    }

    public function test_every_admin_page_renders(): void
    {
        $session = $this->played('Amaya', '0711234501', 420);
        $pizza = Pizza::first();
        $ingredient = Ingredient::first();

        $this->actingAs($this->admin);
        foreach (['/admin', '/admin/pizzas', '/admin/pizzas/create', "/admin/pizzas/{$pizza->id}/edit",
            '/admin/ingredients', '/admin/ingredients/create', "/admin/ingredients/{$ingredient->id}/edit",
            '/admin/players', "/admin/players/{$session->player_id}", '/admin/sessions', "/admin/sessions/{$session->uuid}",
            '/admin/leaderboard', '/admin/leaderboard?period=all', '/admin/settings', '/admin/vouchers', '/admin/profile'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_dashboard_stats_and_chart_data(): void
    {
        $this->played('Amaya', '0711234501', 400);
        $this->played('Dilan', '0711234502', 200);

        $this->actingAs($this->admin)->get('/admin')->assertOk()
            ->assertViewHas('stats', fn ($s) => $s['gamesToday'] === 2 && $s['avgToday'] === 300 && $s['topToday'] === 400 && $s['players'] === 2)
            ->assertViewHas('hourly', fn ($h) => count($h['values']) === 24 && array_sum($h['values']) === 2)
            ->assertViewHas('daily', fn ($d) => count($d['values']) === 14 && end($d['values']) === 2)
            ->assertSee('data-chart', false);
    }

    // -------------------------------------------------------------- pizzas

    public function test_create_pizza_with_photo_and_recipe(): void
    {
        $this->actingAs($this->admin)->post('/admin/pizzas', [
            'name' => 'Spicy Chicken',
            'is_active' => '1',
            'sort_order' => 5,
            'image' => UploadedFile::fake()->image('pizza.png', 600, 600),
            'recipe' => $this->recipeInput(['chicken' => 5, 'jalapeno' => 2]),
        ])->assertRedirect('/admin/pizzas');

        $pizza = Pizza::where('slug', 'spicy-chicken')->firstOrFail();
        $this->assertTrue($pizza->is_active);
        $this->assertStringStartsWith('uploads/pizzas/', $pizza->image_path);
        Storage::disk('public')->assertExists($pizza->image_path);
        $this->assertSame(['chicken' => 5, 'jalapeno' => 2],
            $pizza->ingredients->mapWithKeys(fn ($i) => [$i->slug => $i->pivot->required_count])->all());
        // Shows up for players.
        $this->assertTrue(Pizza::active()->whereKey($pizza->id)->exists());
    }

    public function test_pizza_needs_a_topping_and_ignores_distractors(): void
    {
        $this->actingAs($this->admin)->post('/admin/pizzas', [
            'name' => 'Choc Pizza',
            'recipe' => $this->recipeInput(['chocolate' => 3]),
        ])->assertSessionHasErrors('recipe');

        $this->assertFalse(Pizza::where('name', 'Choc Pizza')->exists());
    }

    public function test_update_pizza_replaces_photo_and_recipe(): void
    {
        $pizza = Pizza::where('slug', 'margherita')->first();
        $this->actingAs($this->admin);

        $this->put("/admin/pizzas/{$pizza->id}", [
            'name' => 'Margherita Classic', 'slug' => 'margherita', 'is_active' => '1',
            'image' => UploadedFile::fake()->image('a.png'),
            'recipe' => $this->recipeInput(['tomato' => 6]),
        ])->assertRedirect('/admin/pizzas');
        $old = $pizza->fresh()->image_path;

        $this->put("/admin/pizzas/{$pizza->id}", [
            'name' => 'Margherita Classic', 'slug' => 'margherita', 'is_active' => '0',
            'image' => UploadedFile::fake()->image('b.png'),
            'recipe' => $this->recipeInput(['tomato' => 6, 'olive' => 2]),
        ]);

        $fresh = $pizza->fresh();
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($fresh->image_path);
        $this->assertFalse($fresh->is_active);
        $this->assertSame('Margherita Classic', $fresh->name);
        $this->assertCount(2, $fresh->ingredients);
    }

    public function test_played_pizza_cannot_be_deleted_but_new_one_can(): void
    {
        $played = $this->played('Amaya', '0711234501', 100)->pizza;
        $this->actingAs($this->admin)->delete("/admin/pizzas/{$played->id}")->assertSessionHas('error');
        $this->assertModelExists($played);

        $fresh = Pizza::create(['name' => 'Temp', 'is_active' => false]);
        $this->delete("/admin/pizzas/{$fresh->id}")->assertSessionHas('status');
        $this->assertModelMissing($fresh);
    }

    // --------------------------------------------------------- ingredients

    public function test_create_ingredient_requires_png_or_webp_icon(): void
    {
        $this->actingAs($this->admin);

        $this->post('/admin/ingredients', [
            'name' => 'Corn', 'color' => '#FFD700', 'is_active' => '1',
            'icon' => UploadedFile::fake()->create('corn.svg', 2, 'image/svg+xml'),
        ])->assertSessionHasErrors('icon');

        $this->post('/admin/ingredients', [
            'name' => 'Corn', 'color' => '#ffd700', 'is_active' => '1', 'is_distractor' => '0',
            'icon' => UploadedFile::fake()->image('corn.png', 256, 256),
        ])->assertRedirect('/admin/ingredients');

        $corn = Ingredient::where('slug', 'corn')->firstOrFail();
        $this->assertFalse($corn->is_distractor);
        $this->assertSame('#FFD700', $corn->color);
        Storage::disk('public')->assertExists($corn->icon_path);
    }

    public function test_recipe_topping_cannot_be_deleted_or_turned_into_distractor(): void
    {
        $tomato = Ingredient::where('slug', 'tomato')->first();
        $this->actingAs($this->admin);

        $this->delete("/admin/ingredients/{$tomato->id}")->assertSessionHas('error');
        $this->assertModelExists($tomato);

        $this->put("/admin/ingredients/{$tomato->id}", [
            'name' => 'Tomato', 'color' => '#E53935', 'is_distractor' => '1', 'is_active' => '1',
        ])->assertSessionHasErrors('is_distractor');
        $this->assertFalse($tomato->fresh()->is_distractor);

        $sock = Ingredient::where('slug', 'sock')->first();
        $this->delete("/admin/ingredients/{$sock->id}")->assertSessionHas('status');
        $this->assertModelMissing($sock);
    }

    // ------------------------------------------------- players & sessions

    public function test_player_and_session_search_and_date_filters(): void
    {
        $this->played('Amaya Perera', '0711234501', 100);
        $old = $this->played('Dilan Silva', '0711234502', 200);
        $old->player->forceFill(['created_at' => now()->subDays(10)])->save();
        $old->forceFill(['created_at' => now()->subDays(10)])->save();

        $this->actingAs($this->admin);
        $this->get('/admin/players?q=perera')->assertSee('Amaya Perera')->assertDontSee('Dilan Silva');
        $this->get('/admin/players?q=0711234502')->assertSee('Dilan Silva')->assertDontSee('Amaya Perera');
        $this->get('/admin/players?from='.now()->subDay()->format('Y-m-d'))->assertSee('Amaya Perera')->assertDontSee('Dilan Silva');

        $this->get('/admin/sessions?q='.$old->short_code)->assertSee('Dilan Silva')->assertDontSee('Amaya Perera');
        $this->get('/admin/sessions?status=started')->assertDontSee('Amaya Perera');
        $this->get('/admin/sessions?from=not-a-date')->assertOk();
    }

    public function test_exports_are_csv_with_bom_and_neutralised_formulas(): void
    {
        $this->played('=HYPERLINK("http://evil")', '0711234501', 321, ['leaderboard_hidden' => true]);

        $this->actingAs($this->admin);

        $players = $this->get('/admin/players/export');
        $players->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $players->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('0711234501', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);

        $sessions = $this->get('/admin/sessions/export')->streamedContent();
        $this->assertStringContainsString('Order no.', $sessions);
        $this->assertStringContainsString('321', $sessions);

        $this->assertSame("'-1+2", Csv::cell('-1+2'));
        $this->assertSame('Normal', Csv::cell('Normal'));
    }

    public function test_delete_player_removes_games_and_releases_nothing_else(): void
    {
        $s = $this->played('Amaya', '0711234501', 100);
        $other = $this->played('Dilan', '0711234502', 200);

        $this->actingAs($this->admin)->delete("/admin/players/{$s->player_id}")->assertRedirect('/admin/players');

        $this->assertModelMissing($s);
        $this->assertModelExists($other);
    }

    // ---------------------------------------------------------- leaderboard

    public function test_remove_and_restore_leaderboard_entry(): void
    {
        $s = $this->played('Amaya', '0711234501', 999);
        $this->actingAs($this->admin);

        $this->patch("/admin/sessions/{$s->uuid}/leaderboard");
        $this->assertTrue($s->fresh()->leaderboard_hidden);
        $this->get('/leaderboard/data')->assertJsonCount(0, 'today');

        $this->patch("/admin/sessions/{$s->uuid}/leaderboard");
        $this->assertFalse($s->fresh()->leaderboard_hidden);
    }

    public function test_reset_today_hides_only_today_and_can_be_restored(): void
    {
        $today = $this->played('Amaya', '0711234501', 300);
        $old = $this->played('Dilan', '0711234502', 500, ['finished_at' => now()->subDays(3)]);

        $this->actingAs($this->admin)->post('/admin/leaderboard/reset-today')->assertSessionHas('status');
        $this->assertTrue($today->fresh()->leaderboard_hidden);
        $this->assertFalse($old->fresh()->leaderboard_hidden);
        $this->assertSame(300, $today->fresh()->score);   // play record kept

        $this->post('/admin/leaderboard/restore-today');
        $this->assertFalse($today->fresh()->leaderboard_hidden);
    }

    // ------------------------------------------------------------- settings

    private function settingsPayload(array $overrides = []): array
    {
        $payload = [];
        foreach (config('game.defaults') as $key => [$default, $type]) {
            if ($type !== 'file') {
                $payload[$key] = $type === 'bool' ? ($default ? '1' : '0') : $default;
            }
        }

        return array_merge($payload, $overrides);
    }

    public function test_settings_are_saved_and_used_by_the_game(): void
    {
        $this->actingAs($this->admin)->put('/admin/settings', $this->settingsPayload([
            'round_duration' => 45,
            'points_correct' => 15,
            'vouchers_enabled' => '1',
            'order_now_url' => 'https://example.com/order',
            'footer_text' => '© Pizza Hut Sri Lanka',
        ]))->assertSessionHas('status');

        $this->assertSame(45, setting('round_duration'));
        $this->assertSame(15, setting('points_correct'));
        $this->assertTrue(setting('vouchers_enabled'));
        $this->get('/')->assertSee('© Pizza Hut Sri Lanka');
    }

    public function test_settings_validation(): void
    {
        $this->actingAs($this->admin)->put('/admin/settings', $this->settingsPayload([
            'round_duration' => 5,
            'spawn_min_ms' => 900, 'spawn_max_ms' => 400,
            'mobile_regex' => '^07(\d{8}$',
            'order_now_url' => 'javascript:alert(1)',
            'interaction_mode' => 'shake',
        ]))->assertSessionHasErrors(['round_duration', 'spawn_max_ms', 'mobile_regex', 'order_now_url', 'interaction_mode']);

        $this->assertSame(60, setting('round_duration'));
    }

    public function test_logo_upload_replaces_placeholder_and_rejects_scripted_svg(): void
    {
        $this->actingAs($this->admin);

        $evil = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->put('/admin/settings', $this->settingsPayload(['files' => ['logo_white_path' => $evil]]))
            ->assertSessionHasErrors('files.logo_white_path');
        $this->get('/')->assertSee('logo placeholder');

        $logo = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 4"><rect width="10" height="4"/></svg>');
        $this->put('/admin/settings', $this->settingsPayload(['files' => ['logo_white_path' => $logo]]))->assertSessionHas('status');

        $path = setting('logo_white_path');
        Storage::disk('public')->assertExists($path);
        $this->get('/')->assertDontSee('logo placeholder')->assertSee(basename($path));

        $this->put('/admin/settings', $this->settingsPayload(['remove' => ['logo_white_path' => '1']]));
        Storage::disk('public')->assertMissing($path);
        $this->assertSame('', setting('logo_white_path'));
    }

    public function test_restore_default_settings(): void
    {
        $this->actingAs($this->admin)->put('/admin/settings', $this->settingsPayload(['round_duration' => 90]));
        $this->assertSame(90, setting('round_duration'));

        $this->post('/admin/settings/reset');
        $this->assertSame(60, setting('round_duration'));
    }

    // ------------------------------------------------------------- vouchers

    public function test_generate_import_redeem_and_delete_vouchers(): void
    {
        $this->actingAs($this->admin);

        $this->post('/admin/vouchers/generate', ['count' => 10, 'prefix' => 'xmas'])->assertSessionHas('status');
        $this->assertSame(10, Voucher::where('code', 'like', 'XMAS-%')->count());

        $this->post('/admin/vouchers/import', [
            'codes' => "code\nABC-1\nabc-1\nABC-2",
            'file' => UploadedFile::fake()->createWithContent('codes.csv', "code,note\nCSV-9,x\n"),
        ])->assertSessionHas('status');
        $this->assertTrue(Voucher::where('code', 'CSV-9')->exists());
        $this->assertSame(13, Voucher::count());

        // Hand one out, then redeem it.
        app(\App\Services\SettingsService::class)->set('vouchers_enabled', true);
        app(\App\Services\SettingsService::class)->set('voucher_threshold', 10);
        $session = $this->played('Amaya', '0711234501', 50);
        $given = app(VoucherService::class)->claim($session)['voucher'];

        $this->patch("/admin/vouchers/{$given->id}/redeem");
        $this->assertNotNull($given->fresh()->redeemed_at);
        $this->delete("/admin/vouchers/{$given->id}")->assertSessionHas('error');
        $this->assertModelExists($given);

        $spare = Voucher::available()->first();
        $this->patch("/admin/vouchers/{$spare->id}/redeem")->assertSessionHas('error');
        $this->delete("/admin/vouchers/{$spare->id}")->assertSessionHas('status');
        $this->assertModelMissing($spare);

        $this->get('/admin/vouchers?status=redeemed')->assertSee($given->code);
        $this->assertStringContainsString($given->code, $this->get('/admin/vouchers/export?status=redeemed')->streamedContent());
    }
}
