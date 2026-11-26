<?php

namespace Tests\Feature\Turfz;

use App\Models\Booking;
use App\Models\DemandForecast;
use App\Models\Review;
use App\Models\SchedulingSuggestion;
use App\Models\TimeSlot;
use App\Services\SchedulingAssistant;

/** FR-10, FR-11, FR-14, NFR-08 — TC-13, TC-14 */
class ReviewAndDashboardTest extends TurfzTestCase
{
    /** TC-13 */
    public function test_review_only_after_completed_booking_and_once_per_turf(): void
    {
        $arena = $this->arena();
        $player = $this->player();
        $stranger = $this->player();
        $played = $this->slot($arena, '2026-11-20', 18);
        Booking::factory()->forSlot($played)->create(['user_id' => $player->id]);

        $this->actingAs($player)->post("/arenas/{$arena->id}/reviews", ['rating' => 5, 'comment' => 'Great'])
            ->assertSessionHas('success');
        $this->actingAs($player)->post("/arenas/{$arena->id}/reviews", ['rating' => 4])->assertSessionHas('failed');
        $this->actingAs($stranger)->post("/arenas/{$arena->id}/reviews", ['rating' => 1])->assertSessionHas('failed');
        $this->actingAs($player)->post("/arenas/{$arena->id}/reviews", ['rating' => 6])->assertSessionHasErrors('rating');

        $this->assertSame(1, Review::count());
    }

    public function test_upcoming_booking_does_not_allow_a_review(): void
    {
        $arena = $this->arena();
        $player = $this->player();
        Booking::factory()->forSlot($this->slot($arena, '2026-11-28', 18))->create(['user_id' => $player->id]);

        $this->actingAs($player)->post("/arenas/{$arena->id}/reviews", ['rating' => 5])->assertSessionHas('failed');
    }

    /** TC-14 */
    public function test_owner_dashboard_shows_correct_totals_and_forecast_suggestions(): void
    {
        $owner = $this->owner();
        $arena = $this->arena($owner, 'Westlands', ['price_per_hour' => 3000]);
        $other = $this->arena(null, 'Karen'); // another owner's turf must not count

        // Last 7 days: 4 offered slots, 2 booked, 1 cancelled booking.
        $s1 = $this->slot($arena, '2026-11-20', 18);
        $s2 = $this->slot($arena, '2026-11-21', 18);
        $this->slot($arena, '2026-11-22', 18);
        $this->slot($arena, '2026-11-23', 18);
        Booking::factory()->forSlot($s1)->create(['status' => 'completed']);
        Booking::factory()->forSlot($s2)->create(['status' => 'completed']);
        Booking::factory()->create(['arena_id' => $arena->id, 'date' => '2026-11-22', 'start_time' => '09:00:00', 'end_time' => '10:00:00', 'amount' => 3000, 'status' => 'cancelled']);
        Booking::factory()->forSlot($this->slot($other, '2026-11-21', 18))->create(['status' => 'completed']);
        Review::create(['user_id' => $this->player()->id, 'arena_id' => $arena->id, 'rating' => 4]);

        SchedulingSuggestion::create(['arena_id' => $arena->id, 'type' => 'open_extra_slot', 'weekday' => 6, 'hour' => 18,
            'occupancy' => 0.9, 'message' => 'Saturdays at 18:00 are usually full', 'status' => 'pending']);
        DemandForecast::create(['arena_id' => $arena->id, 'weekday' => 6, 'hour' => 18, 'occupancy' => 0.9, 'weeks_observed' => 6]);

        $response = $this->actingAs($owner)->get('/owner/dashboard?period=7')->assertOk();
        $metrics = $response->viewData('metrics');

        $this->assertSame(2, $metrics['bookings']);
        $this->assertSame(1, $metrics['cancelled']);
        $this->assertSame(50, (int) $metrics['utilisation']);
        $this->assertEquals(6000, $metrics['revenue']);
        $this->assertEquals(4.0, $metrics['rating']);
        $response->assertSee('Saturdays at 18:00 are usually full');
        $response->assertSee('outline: 2px solid #ffc107', false); // high-demand cell on the heat map
    }

    /** FR-14: forecasting flags high- and low-demand cells using exponential smoothing. */
    public function test_scheduling_assistant_flags_high_and_low_demand(): void
    {
        $arena = $this->arena();
        // Six past Saturdays: 18:00 always booked, 07:00 never booked.
        for ($w = 1; $w <= 6; $w++) {
            $date = now()->previous('Saturday')->subWeeks($w - 1)->toDateString();
            Booking::factory()->forSlot($this->slot($arena, $date, 18))->create(['status' => 'completed']);
            $this->slot($arena, $date, 7);
        }

        app(SchedulingAssistant::class)->refresh($arena);

        $this->assertEquals(1.0, DemandForecast::where(['arena_id' => $arena->id, 'weekday' => 6, 'hour' => 18])->value('occupancy'));
        $this->assertDatabaseHas('scheduling_suggestions', ['arena_id' => $arena->id, 'type' => 'open_extra_slot', 'weekday' => 6, 'hour' => 18]);
        $this->assertDatabaseHas('scheduling_suggestions', ['arena_id' => $arena->id, 'type' => 'shorten_hours', 'weekday' => 6, 'hour' => 7]);
    }

    /** NFR-08: suggestions change nothing until the owner acts. */
    public function test_suggestions_only_change_slots_when_owner_accepts(): void
    {
        $owner = $this->owner();
        $arena = $this->arena($owner);
        $quiet = $this->slot($arena, '2026-11-28', 7); // a Saturday
        // Four empty past Saturdays at 07:00 → the nightly job suggests shortening hours.
        for ($w = 1; $w <= 4; $w++) {
            $this->slot($arena, now()->previous('Saturday')->subWeeks($w - 1)->toDateString(), 7);
        }

        app(SchedulingAssistant::class)->refresh($arena); // nightly job
        $suggestion = SchedulingSuggestion::where(['arena_id' => $arena->id, 'type' => 'shorten_hours', 'weekday' => 6, 'hour' => 7])->firstOrFail();
        $this->assertSame('open', $quiet->fresh()->status, 'the job itself changes no slots');

        $this->actingAs($this->owner())->post("/owner/suggestions/{$suggestion->id}/accept")->assertForbidden();
        $this->actingAs($owner)->post("/owner/suggestions/{$suggestion->id}/accept")->assertSessionHas('success');
        $this->assertSame('blocked', $quiet->fresh()->status);
        $this->assertSame('accepted', $suggestion->fresh()->status);
    }

    public function test_open_extra_slot_suggestion_creates_slots_when_accepted(): void
    {
        $owner = $this->owner();
        $arena = $this->arena($owner);
        $suggestion = SchedulingSuggestion::create(['arena_id' => $arena->id, 'type' => 'open_extra_slot', 'weekday' => 6, 'hour' => 22,
            'occupancy' => 0.9, 'message' => 'busy', 'status' => 'pending']);

        $this->actingAs($owner)->post("/owner/suggestions/{$suggestion->id}/accept");

        // 4 Saturdays × (22:00 and 23:00)
        $this->assertSame(8, TimeSlot::where('arena_id', $arena->id)->count());
    }

    public function test_owner_pages_render(): void
    {
        $owner = $this->owner();
        $arena = $this->arena($owner);
        Booking::factory()->forSlot($this->slot($arena))->create();

        foreach (['/owner/dashboard', '/owner/arenas', '/owner/bookings?status=all', '/owner/customers', '/owner/reports',
            '/owner/settings', '/owner/arenas/create', "/owner/arenas/{$arena->id}/edit", "/owner/arenas/{$arena->id}/slots"] as $url) {
            $this->actingAs($owner)->get($url)->assertOk();
        }
    }
}
