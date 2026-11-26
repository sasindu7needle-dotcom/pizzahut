<?php

namespace App\Services;

use App\Models\GameSession;
use App\Models\Pizza;
use App\Models\Player;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Creates game sessions, tracks which sessions belong to this browser, and
 * enforces play limits. Start/finish/anti-cheat rules are added in Phase 3.
 */
class GameSessionService
{
    /** Session keys */
    private const CURRENT = 'game.current';
    private const OWNED = 'game.owned';

    public function __construct(private SettingsService $settings) {}

    /**
     * Returns a reason string when this mobile may not play now, else null.
     */
    public function playBlockedReason(string $mobile): ?string
    {
        $sessions = GameSession::query()
            ->whereHas('player', fn ($q) => $q->where('mobile', $mobile));

        if (! $this->settings->get('allow_replay_same_mobile')
            && (clone $sessions)->completed()->exists()) {
            return 'This mobile number has already played. Thanks for playing with Pizza Hut!';
        }

        $maxPerDay = (int) $this->settings->get('max_plays_per_day');

        if ($maxPerDay > 0
            && (clone $sessions)->whereNotNull('started_at')->today('started_at')->count() >= $maxPerDay) {
            return "You've reached today's play limit ({$maxPerDay}). Come back tomorrow!";
        }

        return null;
    }

    /**
     * Register (or update) the player by mobile and open a fresh session.
     *
     * @param  array<string, mixed>  $data  validated registration data
     */
    public function register(array $data, Request $request): GameSession
    {
        return DB::transaction(function () use ($data, $request) {
            $player = Player::firstOrNew(['mobile' => $data['mobile']]);
            $player->fill([
                'name' => $data['name'],
                'email' => $data['email'] ?? $player->email,
                'age_group' => $data['age_group'] ?? $player->age_group,
                'city' => $data['city'] ?? $player->city,
                'consent_terms' => true,
                'consent_marketing' => (bool) ($data['consent_marketing'] ?? false),
            ])->save();

            $session = $this->openSession($player, $request);

            return $session;
        });
    }

    /** New session for an existing player (used by "Play again"). */
    public function openSession(Player $player, Request $request): GameSession
    {
        $session = $player->gameSessions()->create([
            'status' => GameSession::STATUS_REGISTERED,
            'ip' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
        ]);

        $this->remember($session, $request);

        return $session;
    }

    public function choosePizza(GameSession $session, Pizza $pizza): void
    {
        $session->update(['pizza_id' => $pizza->id]);
    }

    /** Mark the session as owned by (and current for) this browser. */
    public function remember(GameSession $session, Request $request): void
    {
        $owned = $request->session()->get(self::OWNED, []);
        $owned[] = $session->uuid;

        // Keep the list short — a kiosk browser sees many players.
        $request->session()->put(self::OWNED, array_slice(array_unique($owned), -20));
        $request->session()->put(self::CURRENT, $session->uuid);
    }

    public function owns(GameSession $session, Request $request): bool
    {
        return in_array($session->uuid, $request->session()->get(self::OWNED, []), true);
    }

    /** The registered-but-not-started session for this browser, if any. */
    public function current(Request $request): ?GameSession
    {
        $uuid = $request->session()->get(self::CURRENT);

        return $uuid
            ? GameSession::where('uuid', $uuid)->where('status', GameSession::STATUS_REGISTERED)->first()
            : null;
    }

    public function forget(Request $request): void
    {
        $request->session()->forget([self::CURRENT, self::OWNED]);
    }
}
