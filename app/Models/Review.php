<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * FR-10: a 1–5 star rating and comment, once per player per turf.
 */
class Review extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'arena_id', 'rating', 'comment'];

    protected function casts(): array
    {
        return ['rating' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function arena(): BelongsTo
    {
        return $this->belongsTo(Arena::class);
    }
}
