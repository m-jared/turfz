<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * A bookable period on a turf (FR-04). A slot holds at most one booking (NFR-03).
 */
class TimeSlot extends Model
{
    use HasFactory;

    public const OPEN = 'open';

    public const BOOKED = 'booked';

    public const BLOCKED = 'blocked';

    protected $fillable = ['arena_id', 'date', 'start_time', 'end_time', 'price', 'status'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
        ];
    }

    public function arena(): BelongsTo
    {
        return $this->belongsTo(Arena::class);
    }

    public function booking(): HasOne
    {
        return $this->hasOne(Booking::class);
    }

    public function startsAt(): Carbon
    {
        return Carbon::parse($this->date.' '.$this->start_time);
    }

    public function endsAt(): Carbon
    {
        return Carbon::parse($this->date.' '.$this->end_time);
    }

    public function isBookable(): bool
    {
        return $this->status === self::OPEN && $this->startsAt()->isFuture();
    }

    public function label(): string
    {
        return substr($this->start_time, 0, 5).' – '.substr($this->end_time, 0, 5);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', self::OPEN);
    }

    /** Slots that have not started yet. */
    public function scopeUpcoming(Builder $query): Builder
    {
        $now = now();

        return $query->where(function (Builder $q) use ($now) {
            $q->where('date', '>', $now->toDateString())
                ->orWhere(function (Builder $q) use ($now) {
                    $q->where('date', $now->toDateString())
                        ->where('start_time', '>', $now->format('H:i:s'));
                });
        });
    }
}
