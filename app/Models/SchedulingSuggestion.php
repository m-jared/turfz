<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Advice produced by the SchedulingAssistant. Nothing changes until the owner acts (NFR-08).
 */
class SchedulingSuggestion extends Model
{
    public const OPEN_EXTRA_SLOT = 'open_extra_slot';

    public const SHORTEN_HOURS = 'shorten_hours';

    protected $fillable = ['arena_id', 'type', 'weekday', 'hour', 'occupancy', 'message', 'status', 'acted_at'];

    protected function casts(): array
    {
        return ['occupancy' => 'float', 'acted_at' => 'datetime'];
    }

    public function arena(): BelongsTo
    {
        return $this->belongsTo(Arena::class);
    }
}
