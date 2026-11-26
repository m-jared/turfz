<?php

namespace Tests\Feature\Turfz;

use App\Models\Booking;

/** FR-05, FR-06 — TC-07, TC-08, part of TC-17 */
class SearchAndCalendarTest extends TurfzTestCase
{
    /** TC-07: Westlands, Saturday 18:00, max KES 4,000 — only matching turfs, nearest first. */
    public function test_search_filters_by_date_time_and_price_and_sorts_by_distance(): void
    {
        $near = $this->arena(null, 'Westlands', ['name' => 'Near Turf', 'price_per_hour' => 3000]);
        $farther = $this->arena(null, 'Kilimani', ['name' => 'Farther Turf', 'price_per_hour' => 3500]);
        $tooDear = $this->arena(null, 'Westlands', ['name' => 'Dear Turf', 'price_per_hour' => 6000]);
        $noSlot = $this->arena(null, 'Parklands', ['name' => 'Closed Turf', 'price_per_hour' => 2000]);
        $farthest = $this->arena(null, 'Karen', ['name' => 'Karen Turf', 'price_per_hour' => 2500]);

        foreach ([$near, $farther, $tooDear, $farthest] as $a) {
            $this->slot($a, '2026-11-28', 18);
        }
        $this->slot($noSlot, '2026-11-28', 9);

        $response = $this->getJson('/showArenas?area=Westlands&date=2026-11-28&time=18:00&max_price=4000')->assertOk();
        $names = collect($response->json('data'))->pluck('name')->all();

        $this->assertSame(['Near Turf', 'Farther Turf', 'Karen Turf'], $names);
        $this->assertNotContains('Dear Turf', $names);
        $this->assertLessThan(
            collect($response->json('data'))->firstWhere('name', 'Farther Turf')['distance_km'],
            collect($response->json('data'))->firstWhere('name', 'Near Turf')['distance_km']
        );
    }

    public function test_players_saved_area_is_used_when_no_area_is_chosen(): void
    {
        $this->arena(null, 'Karen', ['name' => 'Karen Turf']);
        $this->arena(null, 'Kasarani', ['name' => 'Kasarani Turf']);

        $player = $this->player(['preferred_location' => 'Kasarani']);
        $names = collect($this->actingAs($player)->getJson('/showArenas')->json('data'))->pluck('name')->all();
        $this->assertSame(['Kasarani Turf', 'Karen Turf'], $names);
    }

    /** TC-08 */
    public function test_booked_and_blocked_slots_are_shown_but_cannot_be_selected(): void
    {
        $arena = $this->arena();
        $booked = $this->slot($arena, '2026-11-28', 18);
        Booking::factory()->forSlot($booked)->create();
        $this->slot($arena, '2026-11-28', 19, ['status' => 'blocked']);
        $open = $this->slot($arena, '2026-11-28', 20);

        $html = $this->get("/singleArena/{$arena->id}?date=2026-11-28")->assertOk()->getContent();
        $this->assertStringContainsString('slot-btn unavailable', $html);
        $this->assertStringNotContainsString('value="'.$booked->id.'"', $html);
        $this->assertStringContainsString('value="'.$open->id.'"', $html);

        $json = $this->getJson("/arenas/{$arena->id}/slots?date=2026-11-28")->json('slots');
        $this->assertSame([false, false, true], array_column($json, 'available'));
    }

    /** TC-17: SQL injection string in search is treated as text. */
    public function test_sql_injection_in_search_is_treated_as_text(): void
    {
        $this->arena(null, 'Westlands', ['name' => 'Safe Turf']);

        $this->getJson('/showArenas?q='.urlencode("' OR 1=1 --"))->assertOk()->assertJsonPath('meta.total', 0);
        $this->assertDatabaseHas('arenas', ['name' => 'Safe Turf']);
    }
}
