<?php

namespace App\Services;

use App\Models\GameSession;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Voucher codes for high scores.
 *
 * Codes are pre-generated (or imported) into the vouchers table; a code is
 * handed out at most once, and each player (mobile number) gets at most one
 * voucher so replaying can't farm codes.
 */
class VoucherService
{
    /** Eligible = vouchers on, round completed, score >= threshold. */
    public function eligible(GameSession $session): bool
    {
        return (bool) setting('vouchers_enabled')
            && $session->isCompleted()
            && $session->score >= (int) setting('voucher_threshold');
    }

    /**
     * Assign (or return the already-assigned) voucher for this session.
     *
     * @return array{voucher: ?Voucher, status: 'new'|'existing'|'already_rewarded'|'sold_out'|'not_eligible'}
     */
    public function claim(GameSession $session): array
    {
        if ($existing = $session->voucher) {
            return ['voucher' => $existing, 'status' => 'existing'];
        }

        if (! $this->eligible($session)) {
            return ['voucher' => null, 'status' => 'not_eligible'];
        }

        return DB::transaction(function () use ($session) {
            $playerVoucher = Voucher::query()
                ->whereHas('gameSession', fn ($q) => $q->where('player_id', $session->player_id))
                ->first();

            if ($playerVoucher) {
                return ['voucher' => $playerVoucher, 'status' => 'already_rewarded'];
            }

            $voucher = Voucher::available()->orderBy('id')->lockForUpdate()->first();

            if (! $voucher) {
                return ['voucher' => null, 'status' => 'sold_out'];
            }

            $voucher->update(['game_session_id' => $session->id, 'assigned_at' => now()]);

            return ['voucher' => $voucher, 'status' => 'new'];
        });
    }

    /**
     * Create `count` unique codes like "PH-7K2Q-9MXA".
     *
     * @return int number created
     */
    public function generate(int $count, string $prefix = 'PH'): int
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $created = 0;

        while ($created < $count) {
            $batch = [];
            for ($i = 0; $i < min(500, $count - $created); $i++) {
                $code = $prefix;
                foreach ([4, 4] as $len) {
                    $code .= '-';
                    for ($j = 0; $j < $len; $j++) {
                        $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
                    }
                }
                $batch[$code] = ['code' => $code, 'created_at' => now(), 'updated_at' => now()];
            }

            $created += Voucher::insertOrIgnore(array_values($batch));
        }

        return $created;
    }

    /** Import codes (one per line / CSV first column). Returns number added. */
    public function import(iterable $codes): int
    {
        $rows = collect($codes)
            ->map(fn ($c) => Str::upper(trim((string) $c)))
            ->filter(fn ($c) => $c !== '' && strlen($c) <= 40)
            ->unique()
            ->map(fn ($c) => ['code' => $c, 'created_at' => now(), 'updated_at' => now()]);

        return $rows->chunk(500)->sum(fn ($chunk) => Voucher::insertOrIgnore($chunk->values()->all()));
    }
}
