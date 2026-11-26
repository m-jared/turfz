<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Nightly output of the RecommendationEngine (FR-12).
 */
class Recommendation extends Model
{
    protected $fillable = ['user_id', 'arena_id', 'score', 'source', 'rank'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function arena(): BelongsTo
    {
        return $this->belongsTo(Arena::class);
    }
}
