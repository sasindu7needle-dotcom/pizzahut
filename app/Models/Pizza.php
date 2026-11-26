<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A pizza variety the player can choose (the "recipe").
 */
class Pizza extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'image_path',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Pizza $pizza) {
            if (blank($pizza->slug)) {
                $pizza->slug = Str::slug($pizza->name);
            }
        });
    }

    /** All ingredients mapped to this pizza (the recipe), with required counts. */
    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(Ingredient::class, 'pizza_ingredient')
            ->withPivot('required_count')
            ->orderBy('ingredients.sort_order');
    }

    public function gameSessions(): HasMany
    {
        return $this->hasMany(GameSession::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Public URL for the pizza image. Supports both seeded paths under
     * public/ and admin uploads on the "public" disk (prefixed "uploads/").
     */
    public function getImageUrlAttribute(): ?string
    {
        return media_url($this->image_path);
    }
}
