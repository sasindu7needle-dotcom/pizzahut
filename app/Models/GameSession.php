<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * One play-through: registered -> started -> finished -> baked.
 * Routed by its public UUID, never by the numeric id.
 */
class GameSession extends Model
{
    public const STATUS_REGISTERED = 'registered';
    public const STATUS_STARTED = 'started';
    public const STATUS_FINISHED = 'finished';
    public const STATUS_BAKED = 'baked';

    protected $fillable = [
        'player_id',
        'pizza_id',
        'status',
        'started_at',
        'finished_at',
        'round_duration',
        'score',
        'correct_count',
        'wrong_count',
        'missed_count',
        'best_combo',
        'accuracy',
        'bonus_awarded',
        'leaderboard_hidden',
        'events',
        'pizza_layout',
        'ip',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'round_duration' => 'integer',
            'score' => 'integer',
            'correct_count' => 'integer',
            'wrong_count' => 'integer',
            'missed_count' => 'integer',
            'best_combo' => 'integer',
            'accuracy' => 'decimal:2',
            'bonus_awarded' => 'boolean',
            'leaderboard_hidden' => 'boolean',
            'events' => 'array',
            'pizza_layout' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (GameSession $session) {
            $session->uuid ??= (string) Str::uuid();
            $session->short_code ??= static::generateShortCode();
        });
    }

    /** Unique, human-friendly order number, e.g. "PH-7K2Q9". */
    public static function generateShortCode(): string
    {
        // No 0/O/1/I to avoid confusion when read aloud at the counter.
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $code = 'PH-';
            for ($i = 0; $i < 5; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (static::where('short_code', $code)->exists());

        return $code;
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    public function pizza(): BelongsTo
    {
        return $this->belongsTo(Pizza::class);
    }

    public function voucher(): HasOne
    {
        return $this->hasOne(Voucher::class);
    }

    /** Games that have a validated score (finished or baked). */
    public function scopeCompleted(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_FINISHED, self::STATUS_BAKED]);
    }

    /** Finished during the booth's local day (GAME_TIMEZONE), not the UTC day. */
    public function scopeToday(Builder $query, string $column = 'finished_at'): Builder
    {
        return $query->whereBetween($column, static::todayRange());
    }

    /** Entries allowed on public leaderboards. */
    public function scopeOnLeaderboard(Builder $query): Builder
    {
        return $query->completed()->where('leaderboard_hidden', false);
    }

    /**
     * Start/end of "today" in the booth's timezone, as UTC timestamps.
     *
     * @return array{0: \Illuminate\Support\Carbon, 1: \Illuminate\Support\Carbon}
     */
    public static function todayRange(): array
    {
        $now = now(config('game.display_timezone'));

        return [$now->copy()->startOfDay()->utc(), $now->copy()->endOfDay()->utc()];
    }

    public function finishedToday(): bool
    {
        [$from, $to] = static::todayRange();

        return $this->finished_at !== null && $this->finished_at->between($from, $to);
    }

    public function isCompleted(): bool
    {
        return in_array($this->status, [self::STATUS_FINISHED, self::STATUS_BAKED], true);
    }

    /**
     * WIN = winner feature on, round completed, score at/above the admin
     * cut-off (setting win_threshold). Winners get the win_reward (extra slice).
     */
    public function isWinner(): bool
    {
        return (bool) setting('win_enabled')
            && $this->isCompleted()
            && (int) $this->score >= (int) setting('win_threshold');
    }

    /**
     * Below the cut-off while the winner feature is on. These players skip
     * receipt -> bake -> result and end on the short "game over" screen.
     * With the feature off everyone keeps the full flow.
     */
    public function endsWithoutWin(): bool
    {
        return (bool) setting('win_enabled')
            && $this->isCompleted()
            && ! $this->isWinner();
    }
}
