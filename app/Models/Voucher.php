<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Voucher extends Model
{
    protected $fillable = [
        'code',
        'game_session_id',
        'assigned_at',
        'redeemed_at',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'redeemed_at' => 'datetime',
        ];
    }

    public function gameSession(): BelongsTo
    {
        return $this->belongsTo(GameSession::class);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->whereNull('game_session_id');
    }
}
