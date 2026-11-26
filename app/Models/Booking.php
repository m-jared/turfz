<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A player's reservation of one time slot (FR-07).
 */
class Booking extends Model
{
    use HasFactory;

    public const CONFIRMED = 'confirmed';

    public const CANCELLED = 'cancelled';

    public const COMPLETED = 'completed';

    protected $fillable = [
        'reference', 'arena_id', 'user_id', 'time_slot_id', 'date',
        'start_time', 'end_time', 'amount', 'status', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'cancelled_at' => 'datetime',
        ];
    }

    /** The Player who made the booking. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function arena(): BelongsTo
    {
        return $this->belongsTo(Arena::class);
    }

    public function timeSlot(): BelongsTo
    {
        return $this->belongsTo(TimeSlot::class);
    }

    public function startsAt(): Carbon
    {
        return Carbon::parse($this->date.' '.$this->start_time);
    }

    public function endsAt(): Carbon
    {
        return Carbon::parse($this->date.' '.$this->end_time);
    }

    public function isActive(): bool
    {
        return $this->status === self::CONFIRMED;
    }

    /** FR-09: cancellable up to N hours before kick-off. */
    public function canBeCancelled(): bool
    {
        return $this->isActive()
            && now()->addHours(config('turfz.cancellation_cutoff_hours'))->lte($this->startsAt());
    }

    /** A booking counts as completed once its slot has ended and it was not cancelled. */
    public function hasBeenPlayed(): bool
    {
        return $this->status === self::COMPLETED
            || ($this->status === self::CONFIRMED && $this->endsAt()->isPast());
    }

    public function timeLabel(): string
    {
        return substr($this->start_time, 0, 5).' – '.substr($this->end_time, 0, 5);
    }
}
