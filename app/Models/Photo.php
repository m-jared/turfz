<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * TurfPhoto: gallery images for a turf (FR-03).
 */
class Photo extends Model
{
    protected $fillable = ['arena_id', 'image_path'];

    public function arena(): BelongsTo
    {
        return $this->belongsTo(Arena::class);
    }

    public function url(): string
    {
        return asset('storage/'.$this->image_path);
    }
}
