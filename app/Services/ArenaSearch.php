<?php

namespace App\Services;

use App\Models\Arena;
use App\Models\TimeSlot;
use App\Models\User;
use App\Support\Geo;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * FR-05: search turfs by location, date, time and maximum price.
 * Price/date/time are filtered in SQL; distance is computed with the
 * Haversine formula on stored coordinates and is the default sort.
 */
class ArenaSearch
{
    /**
     * @param  array{q?:string,area?:string,lat?:float|string,lng?:float|string,date?:string,time?:string,max_price?:int|string,sort?:string}  $filters
     * @return array{results: LengthAwarePaginator, origin: array{0: float, 1: float}|null, originLabel: string|null}
     */
    public function search(array $filters, ?User $user = null, int $perPage = 9, int $page = 1): array
    {
        [$origin, $originLabel] = $this->resolveOrigin($filters, $user);

        $query = Arena::query()->active()->withAvg('reviews', 'rating')->withCount('reviews');

        if ($text = trim((string) ($filters['q'] ?? ''))) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$text}%")->orWhere('location', 'like', "%{$text}%"));
        }

        $date = $filters['date'] ?? null;
        $time = $filters['time'] ?? null;
        $maxPrice = isset($filters['max_price']) && $filters['max_price'] !== '' ? (float) $filters['max_price'] : null;

        if ($date || $time) {
            // Only turfs with at least one open slot matching the date/time (and price).
            $query->whereHas('timeSlots', function ($q) use ($date, $time, $maxPrice) {
                $q->open()->upcoming();
                if ($date) {
                    $q->where('date', $date);
                }
                if ($time) {
                    $t = substr($time, 0, 5).':00';
                    $q->where('start_time', '<=', $t)->where('end_time', '>', $t);
                }
                if ($maxPrice !== null) {
                    $q->where('price', '<=', $maxPrice);
                }
            });
        } elseif ($maxPrice !== null) {
            $query->where('price_per_hour', '<=', $maxPrice);
        }

        $arenas = $query->get();

        foreach ($arenas as $arena) {
            $arena->distance_km = ($origin && $arena->hasCoordinates())
                ? round(Geo::haversine($origin[0], $origin[1], $arena->latitude, $arena->longitude), 1)
                : null;
        }

        $arenas = $this->sort($arenas, $filters['sort'] ?? ($origin ? 'distance' : 'rating'));

        $paginator = new LengthAwarePaginator(
            $arenas->forPage($page, $perPage)->values(),
            $arenas->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        return ['results' => $paginator, 'origin' => $origin, 'originLabel' => $originLabel];
    }

    /**
     * Reference point for distances: browser location (used once, never stored),
     * then a chosen area, then the player's saved preferred area.
     *
     * @return array{0: array{0: float, 1: float}|null, 1: string|null}
     */
    public function resolveOrigin(array $filters, ?User $user): array
    {
        if (is_numeric($filters['lat'] ?? null) && is_numeric($filters['lng'] ?? null)) {
            return [[(float) $filters['lat'], (float) $filters['lng']], 'your location'];
        }

        if ($coords = Geo::area($filters['area'] ?? null)) {
            return [$coords, $filters['area']];
        }

        if ($user && ($coords = Geo::area($user->preferred_location))) {
            return [$coords, $user->preferred_location];
        }

        return [null, null];
    }

    /** @param Collection<int, Arena> $arenas */
    private function sort(Collection $arenas, string $sort): Collection
    {
        return match ($sort) {
            'price' => $arenas->sortBy(fn ($a) => (float) $a->price_per_hour)->values(),
            'rating' => $arenas->sortByDesc(fn ($a) => [(float) $a->reviews_avg_rating, $a->reviews_count])->values(),
            default => $arenas->sortBy(fn ($a) => $a->distance_km ?? PHP_FLOAT_MAX)->values(),
        };
    }

    /**
     * Open slots for one turf and date, including booked/blocked ones so the
     * calendar can show them greyed out (FR-06).
     *
     * @return Collection<int, TimeSlot>
     */
    public function slotsFor(Arena $arena, string $date): Collection
    {
        return $arena->timeSlots()->where('date', $date)->orderBy('start_time')->get();
    }
}
