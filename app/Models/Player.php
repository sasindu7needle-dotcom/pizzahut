<?php

namespace App\Models;

use App\Support\MobileMask;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A person who registered at the kiosk to play.
 */
class Player extends Model
{
    protected $fillable = [
        'name',
        'mobile',
        'email',
        'age_group',
        'city',
        'consent_terms',
        'consent_marketing',
    ];

    protected function casts(): array
    {
        return [
            'consent_terms' => 'boolean',
            'consent_marketing' => 'boolean',
        ];
    }

    public function gameSessions(): HasMany
    {
        return $this->hasMany(GameSession::class);
    }

    /** Masked mobile for public display, e.g. 071****567. */
    public function getMaskedMobileAttribute(): string
    {
        return MobileMask::mask($this->mobile);
    }

    /** First name only, for public leaderboards. */
    public function getDisplayNameAttribute(): string
    {
        return strtok(trim($this->name), ' ') ?: $this->name;
    }
}
