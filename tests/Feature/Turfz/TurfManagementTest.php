<?php

namespace Tests\Feature\Turfz;

use App\Models\Arena;
use App\Models\Booking;
use App\Models\TimeSlot;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** FR-03, FR-04, NFR-02 — TC-05, TC-06, part of TC-17 */
class TurfManagementTest extends TurfzTestCase
{
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Green Park', 'capacity' => 14, 'phone' => '0712345678', 'email' => 'gp@example.com',
            'location' => 'Westlands, Nairobi', 'latitude' => -1.2676, 'longitude' => 36.8108,
            'price_per_hour' => 3000, 'description' => 'Floodlit pitch', 'opens_at' => '06:00', 'closes_at' => '23:00',
            'lights' => 'yes',
        ], $overrides);
    }

    /** TC-05 */
    public function test_owner_registers_a_facility_with_photos_and_limits_are_enforced(): void
    {
        Storage::fake('public');
        $owner = $this->owner();

        $this->actingAs($owner)->post('/owner/arenas', $this->payload([
            'image' => UploadedFile::fake()->image('cover.jpg', 2400, 1200),
            'photos' => array_map(fn ($i) => UploadedFile::fake()->image("p{$i}.jpg"), range(1, 7)),
        ]))->assertRedirect();

        $arena = Arena::firstOrFail();
        $this->assertSame(8, $arena->photoCount());
        $this->assertSame('+254712345678', $arena->phone);
        Storage::disk('public')->assertExists($arena->main_image);
        $this->assertSame(1600, getimagesize(Storage::disk('public')->path($arena->main_image))[0], 'cover resized to 1600 px');
        $this->assertGreaterThan(0, TimeSlot::where('arena_id', $arena->id)->count(), 'slots generated from opening hours');

        // 11th photo and a 12 MB file are rejected.
        $this->actingAs($owner)->post("/owner/arenas/{$arena->id}", $this->payload([
            'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg'), UploadedFile::fake()->image('c.jpg')],
        ]))->assertSessionHasErrors('photos');
        $this->actingAs($owner)->post("/owner/arenas/{$arena->id}", $this->payload([
            'photos' => [UploadedFile::fake()->image('big.jpg')->size(12 * 1024)],
        ]))->assertSessionHasErrors('photos.0');
        $this->assertSame(8, $arena->fresh()->photoCount());
    }

    public function test_facility_requires_coordinates_and_closing_after_opening(): void
    {
        $this->actingAs($this->owner())->post('/owner/arenas', $this->payload([
            'latitude' => null, 'closes_at' => '05:00', 'image' => UploadedFile::fake()->image('c.jpg'),
        ]))->assertSessionHasErrors(['latitude', 'closes_at']);
    }

    /** TC-06 */
    public function test_duplicate_or_overlapping_slot_is_rejected_by_validation_and_unique_key(): void
    {
        $owner = $this->owner();
        $arena = $this->arena($owner);
        $this->slot($arena, '2026-11-28', 18);

        $this->actingAs($owner)->post("/owner/arenas/{$arena->id}/slots", [
            'date' => '2026-11-28', 'start_time' => '18:00', 'end_time' => '19:00', 'price' => 3000,
        ])->assertSessionHasErrors('start_time');
        $this->actingAs($owner)->post("/owner/arenas/{$arena->id}/slots", [
            'date' => '2026-11-28', 'start_time' => '18:30', 'end_time' => '19:30', 'price' => 3000,
        ])->assertSessionHasErrors('start_time');

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
        TimeSlot::create(['arena_id' => $arena->id, 'date' => '2026-11-28', 'start_time' => '18:00:00', 'end_time' => '19:00:00', 'price' => 1, 'status' => 'open']);
    }

    public function test_owner_can_generate_edit_block_and_delete_slots(): void
    {
        $owner = $this->owner();
        $arena = $this->arena($owner, 'Westlands', ['opens_at' => '18:00:00', 'closes_at' => '21:00:00']);

        $this->actingAs($owner)->post("/owner/arenas/{$arena->id}/slots/generate", [
            'from' => '2026-11-26', 'weeks' => 1, 'minutes' => 60, 'price' => 2500,
        ])->assertRedirect();
        $this->assertSame(7 * 3, TimeSlot::count());

        // Generating again creates nothing new.
        $this->actingAs($owner)->post("/owner/arenas/{$arena->id}/slots/generate", ['from' => '2026-11-26', 'weeks' => 1, 'minutes' => 60]);
        $this->assertSame(21, TimeSlot::count());

        $slot = TimeSlot::first();
        $this->actingAs($owner)->put("/owner/slots/{$slot->id}", [
            'date' => $slot->date, 'start_time' => '18:00', 'end_time' => '19:00', 'price' => 4000,
        ])->assertSessionHasNoErrors();
        $this->assertEquals(4000, $slot->fresh()->price);

        $this->actingAs($owner)->post("/owner/slots/{$slot->id}/block");
        $this->assertSame('blocked', $slot->fresh()->status);
        $this->actingAs($owner)->post("/owner/slots/{$slot->id}/unblock");
        $this->assertSame('open', $slot->fresh()->status);

        $this->actingAs($owner)->delete("/owner/slots/{$slot->id}");
        $this->assertNull($slot->fresh());
    }

    /** TC-17 (owner edits another owner's slot) / NFR-02 */
    public function test_owner_cannot_change_another_owners_facility_or_slots(): void
    {
        $arena = $this->arena();
        $slot = $this->slot($arena);
        $intruder = $this->owner();

        $this->actingAs($intruder)->post("/owner/slots/{$slot->id}/block")->assertForbidden();
        $this->actingAs($intruder)->delete("/owner/slots/{$slot->id}")->assertForbidden();
        $this->actingAs($intruder)->get("/owner/arenas/{$arena->id}/edit")->assertForbidden();
        $this->actingAs($intruder)->post("/owner/arenas/{$arena->id}/delete")->assertForbidden();
        $this->assertSame('open', $slot->fresh()->status);
    }

    public function test_turf_with_booking_history_cannot_be_deleted_but_can_be_hidden(): void
    {
        $owner = $this->owner();
        $arena = $this->arena($owner);
        Booking::factory()->forSlot($this->slot($arena))->create();

        $this->actingAs($owner)->post("/owner/arenas/{$arena->id}/delete")->assertSessionHas('failed');
        $this->assertNotNull($arena->fresh());

        $this->actingAs($owner)->post("/owner/arenas/{$arena->id}/toggle");
        $this->assertFalse($arena->fresh()->is_active);
        $this->assertSame(0, $this->getJson('/showArenas')->json('meta.total'));
    }
}
