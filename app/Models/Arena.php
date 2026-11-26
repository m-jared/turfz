<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A turf facility (TurfFacility in the class diagram).
 */
class Arena extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'name', 'phone', 'email', 'description', 'location', 'latitude', 'longitude',
        'capacity', 'price_per_hour', 'opens_at', 'closes_at', 'headlights', 'main_image',
        'is_active', 'whatsapp', 'facebook', 'x', 'instagram',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'price_per_hour' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Alias that reads better in owner-facing code. */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function timeSlots(): HasMany
    {
        return $this->hasMany(TimeSlot::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->latest();
    }

    public function demandForecasts(): HasMany
    {
        return $this->hasMany(DemandForecast::class);
    }

    public function schedulingSuggestions(): HasMany
    {
        return $this->hasMany(SchedulingSuggestion::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function coverUrl(): string
    {
        if ($this->main_image) {
            return asset('storage/'.$this->main_image);
        }

        $first = $this->relationLoaded('photos') ? $this->photos->first() : $this->photos()->first();

        return $first ? asset('storage/'.$first->image_path) : asset('images/fav.png');
    }

    /** Total number of stored images (cover + gallery), limited to turfz.max_photos. */
    public function photoCount(): int
    {
        return ($this->main_image ? 1 : 0) + $this->photos()->count();
    }

    public function averageRating(): ?float
    {
        $avg = $this->reviews_avg_rating ?? $this->reviews()->avg('rating');

        return $avg !== null ? round((float) $avg, 1) : null;
    }

    public function hasLights(): bool
    {
        return strtolower((string) $this->headlights) === 'yes';
    }
}
