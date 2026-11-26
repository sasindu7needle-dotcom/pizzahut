<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * ?from=YYYY-MM-DD&to=YYYY-MM-DD in the booth's timezone, applied to a UTC column.
 */
class DateFilter
{
    public static function apply(Builder $query, Request $request, string $column): Builder
    {
        $tz = config('game.display_timezone');

        foreach (['from' => 'startOfDay', 'to' => 'endOfDay'] as $key => $edge) {
            if (! $request->filled($key)) {
                continue;
            }

            try {
                $at = Carbon::createFromFormat('Y-m-d', (string) $request->query($key), $tz)->{$edge}()->utc();
            } catch (Throwable) {
                continue;   // ignore malformed dates
            }

            $query->where($column, $key === 'from' ? '>=' : '<=', $at);
        }

        return $query;
    }
}
