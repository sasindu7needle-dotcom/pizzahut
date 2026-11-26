<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/**
 * A falling item. Either a real topping or a distractor ("wrong" item).
 */
class Ingredient extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'icon_path',
        'is_distractor',
        'color',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_distractor' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Ingredient $ingredient) {
            if (blank($ingredient->slug)) {
                $ingredient->slug = Str::slug($ingredient->name);
            }
        });
    }

    public function pizzas(): BelongsToMany
    {
        return $this->belongsToMany(Pizza::class, 'pizza_ingredient')->withPivot('required_count');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    public function scopeToppings(Builder $query): Builder
    {
        return $query->where('is_distractor', false);
    }

    public function scopeDistractors(Builder $query): Builder
    {
        return $query->where('is_distractor', true);
    }

    public function getIconUrlAttribute(): ?string
    {
        return media_url($this->icon_path);
    }
}
