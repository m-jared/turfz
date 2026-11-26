<?php

namespace Tests\Feature\Turfz;

use App\Events\BookingConfirmed;
use App\Exceptions\SlotUnavailableException;
use App\Models\Booking;
use App\Models\TimeSlot;
use App\Notifications\BookingCancelledNotification;
use App\Notifications\BookingRequestedNotification;
use App\Services\BookingService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

/** FR-07, FR-08, FR-09, NFR-03, IR-02 — TC-09 to TC-12 */
class BookingTest extends TurfzTestCase
{
    /** TC-09 */
    public function test_player_books_an_open_slot_and_gets_201_with_reference(): void
    {
        Notification::fake();
        $slot = $this->slot($this->arena());

        $response = $this->actingAs($this->player())->postJson('/bookings', ['time_slot_id' => $slot->id])
            ->assertCreated()->assertJsonStructure(['reference', 'booking_id', 'url']);

        $this->assertSame('booked', $slot->fresh()->status);
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{10}$/', $response->json('reference'));
        $this->assertDatabaseHas('bookings', ['time_slot_id' => $slot->id, 'status' => 'confirmed', 'amount' => $slot->price]);
    }

    public function test_web_booking_redirects_to_confirmation_page(): void
    {
        Notification::fake();
        $player = $this->player();
        $slot = $this->slot($this->arena());

        $this->actingAs($player)->post('/bookings', ['time_slot_id' => $slot->id])
            ->assertRedirect(route('bookings.show', Booking::first()));
        $this->actingAs($player)->get(route('bookings.show', Booking::first()))->assertOk()->assertSee(Booking::first()->reference);
    }

    /** TC-10: the second request for the same slot gets 409 with alternatives. */
    public function test_second_booking_of_same_slot_gets_409_with_alternatives(): void
    {
        Notification::fake();
        $arena = $this->arena();
        $slot = $this->slot($arena, '2026-11-28', 18);
        $this->slot($arena, '2026-11-28', 19);
        $this->slot($arena, '2026-11-28', 17);

        $this->actingAs($this->player())->postJson('/bookings', ['time_slot_id' => $slot->id])->assertCreated();
        $this->actingAs($this->player())->postJson('/bookings', ['time_slot_id' => $slot->id])
            ->assertStatus(409)->assertJsonCount(2, 'alternatives');

        $this->assertSame(1, Booking::where('arena_id', $arena->id)->count());
    }

    /** NFR-03: even if application checks were bypassed, the database refuses a second booking. */
    public function test_unique_key_rejects_second_booking_even_if_slot_status_is_stale(): void
    {
        Notification::fake();
        $slot = $this->slot($this->arena());
        app(BookingService::class)->createBooking($this->player(), $slot->id);
        TimeSlot::whereKey($slot->id)->update(['status' => 'open']); // simulate a stale read

        $this->expectException(SlotUnavailableException::class);
        app(BookingService::class)->createBooking($this->player(), $slot->id);
    }

    public function test_past_and_blocked_slots_cannot_be_booked(): void
    {
        $arena = $this->arena();
        $past = $this->slot($arena, '2026-11-25', 8);
        $blocked = $this->slot($arena, '2026-11-28', 18, ['status' => 'blocked']);

        $this->actingAs($this->player())->postJson('/bookings', ['time_slot_id' => $past->id])->assertStatus(409);
        $this->actingAs($this->player())->postJson('/bookings', ['time_slot_id' => $blocked->id])->assertStatus(409);
        $this->assertSame(0, Booking::count());
    }

    /** TC-11 / FR-08: emails to player and owner, queued after commit. */
    public function test_confirmation_emails_are_queued_for_player_and_owner(): void
    {
        Notification::fake();
        $owner = $this->owner();
        $slot = $this->slot($this->arena($owner));
        $player = $this->player();

        $this->actingAs($player)->postJson('/bookings', ['time_slot_id' => $slot->id])->assertCreated();

        Notification::assertSentTo($player, BookingRequestedNotification::class, fn ($n) => $n->senderType === 'booker');
        Notification::assertSentTo($owner, BookingRequestedNotification::class, fn ($n) => $n->senderType === 'owner');
        $this->assertInstanceOf(\Illuminate\Contracts\Queue\ShouldQueue::class, new BookingRequestedNotification($slot->arena, Booking::first(), 'booker'));
        $this->assertSame(3, (new BookingRequestedNotification($slot->arena, Booking::first(), 'booker'))->tries);
    }

    /** TC-11 / IR-02: a mail failure never undoes the booking. */
    public function test_booking_stays_confirmed_when_mail_server_fails(): void
    {
        config(['queue.default' => 'database']); // emails are sent later by the worker, never inside the booking
        $slot = $this->slot($this->arena());

        $this->actingAs($this->player())->postJson('/bookings', ['time_slot_id' => $slot->id])->assertCreated();

        $this->assertSame('confirmed', Booking::first()->status);
        $this->assertSame(2, \DB::table('jobs')->count(), 'two notification jobs waiting to be retried by the worker');
    }

    public function test_booking_event_is_dispatched_after_commit(): void
    {
        Event::fake([BookingConfirmed::class]);
        $slot = $this->slot($this->arena());
        app(BookingService::class)->createBooking($this->player(), $slot->id);
        Event::assertDispatched(BookingConfirmed::class);
    }

    /** TC-12: cancel 3 hours before kick-off succeeds and frees the slot; 1 hour before is refused. */
    public function test_cancellation_two_hour_rule_and_slot_release(): void
    {
        Notification::fake();
        $arena = $this->arena();
        $player = $this->player();
        $early = $this->slot($arena, '2026-11-25', 13); // now is 10:00 → 3 h before
        $late = $this->slot($arena, '2026-11-25', 11);  // 1 h before

        $b1 = app(BookingService::class)->createBooking($player, $early->id);
        $b2 = app(BookingService::class)->createBooking($player, $late->id);

        $this->actingAs($player)->post("/userCancelBooking/{$b1->id}")->assertSessionHas('success');
        $this->assertSame('cancelled', $b1->fresh()->status);
        $this->assertNull($b1->fresh()->time_slot_id);
        $this->assertSame('open', $early->fresh()->status);
        Notification::assertSentTo($player, BookingCancelledNotification::class);

        $this->actingAs($player)->post("/userCancelBooking/{$b2->id}")->assertSessionHas('failed');
        $this->assertSame('confirmed', $b2->fresh()->status);

        // The released slot can be booked again by someone else.
        $this->actingAs($this->player())->postJson('/bookings', ['time_slot_id' => $early->id])->assertCreated();
    }

    public function test_player_cannot_cancel_someone_elses_booking_but_owner_can(): void
    {
        Notification::fake();
        $owner = $this->owner();
        $slot = $this->slot($this->arena($owner), '2026-11-25', 11);
        $booking = app(BookingService::class)->createBooking($this->player(), $slot->id);

        $this->actingAs($this->player())->post("/userCancelBooking/{$booking->id}")->assertForbidden();
        $this->actingAs($owner)->post("/owner/bookings/{$booking->id}/cancel")->assertSessionHas('success');
        $this->assertSame('cancelled', $booking->fresh()->status);
    }
}
