<?php

namespace Tests\Feature\Turfz;

use App\Models\Booking;
use App\Services\RecommendationEngine;

/** FR-12 — TC-15 */
class RecommendationTest extends TurfzTestCase
{
    private function book($player, $arena, string $date): void
    {
        Booking::factory()->forSlot($this->slot($arena, $date, 18))->create(['user_id' => $player->id, 'status' => 'completed']);
    }

    /** TC-15: a player with history gets turfs liked by similar players; a new player gets popular nearby turfs. */
    public function test_collaborative_recommendations_and_cold_start_fallback(): void
    {
        $a = $this->arena(null, 'Westlands', ['name' => 'A']);
        $b = $this->arena(null, 'Kilimani', ['name' => 'B']);
        $c = $this->arena(null, 'Lavington', ['name' => 'C']);
        $d = $this->arena(null, 'Kasarani', ['name' => 'D']);
        $e = $this->arena(null, 'Roysambu', ['name' => 'E']);

        $me = $this->player();
        $twin = $this->player();
        $other = $this->player();
        foreach (['2026-11-01' => $a, '2026-11-02' => $b, '2026-11-03' => $a] as $date => $arena) {
            $this->book($me, $arena, $date);
        }
        foreach (['2026-11-04' => $a, '2026-11-05' => $b, '2026-11-06' => $c] as $date => $arena) {
            $this->book($twin, $arena, $date);
        }
        foreach (['2026-11-07' => $d, '2026-11-08' => $e, '2026-11-09' => $d, '2026-11-10' => $d] as $date => $arena) {
            $this->book($other, $arena, $date);
        }

        $recs = app(RecommendationEngine::class)->recommendFor($me);
        $this->assertSame($c->id, $recs->first()['arena_id'], 'turf the most similar player booked comes first');
        $this->assertSame('collaborative', $recs->first()['source']);
        $this->assertNotContains($a->id, $recs->pluck('arena_id')->all(), 'already-booked turfs are not recommended');
        $this->assertLessThanOrEqual(5, $recs->count());

        $newcomer = $this->player(['preferred_location' => 'Kasarani']);
        $cold = app(RecommendationEngine::class)->recommendFor($newcomer);
        $this->assertSame('popular', $cold->first()['source']);
        $this->assertSame($d->id, $cold->first()['arena_id'], 'most-booked turf within 5 km of Kasarani');
    }

    public function test_cancelled_bookings_are_ignored(): void
    {
        $a = $this->arena();
        $player = $this->player();
        Booking::factory()->forSlot($this->slot($a))->create(['user_id' => $player->id, 'status' => 'cancelled']);

        $this->assertSame([], app(RecommendationEngine::class)->buildMatrix());
    }

    public function test_dashboard_shows_up_to_five_recommendations(): void
    {
        foreach (range(1, 7) as $i) {
            $this->arena(null, 'Westlands', ['name' => "Turf {$i}"]);
        }
        $player = $this->player(['preferred_location' => 'Westlands']);

        $response = $this->actingAs($player)->get('/dashboard')->assertOk()->assertSee('Recommended for you');
        $this->assertCount(5, $response->viewData('recommended'));
        $this->assertSame(5, $player->recommendations()->count());
    }

    public function test_cosine_similarity(): void
    {
        $this->assertEqualsWithDelta(1.0, RecommendationEngine::cosine([1 => 1, 2 => 1], [1 => 2, 2 => 2]), 1e-9);
        $this->assertSame(0.0, RecommendationEngine::cosine([1 => 1], [2 => 1]));
        $this->assertEqualsWithDelta(0.7071, RecommendationEngine::cosine([1 => 1, 2 => 1], [1 => 1]), 1e-4);
    }
}
