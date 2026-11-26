<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Key/value game setting. Read through App\Services\SettingsService,
 * which casts values by `type` and caches the whole table.
 */
class Setting extends Model
{
    protected $fillable = ['key', 'value', 'type', 'group', 'label'];
}
