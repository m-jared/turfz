<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Smoothed weekday x hour occupancy forecast for a turf (FR-14).
 */
class DemandForecast extends Model
{
    protected $fillable = ['arena_id', 'weekday', 'hour', 'occupancy', 'weeks_observed'];

    protected function casts(): array
    {
        return ['occupancy' => 'float'];
    }

    public function arena(): BelongsTo
    {
        return $this->belongsTo(Arena::class);
    }
}
