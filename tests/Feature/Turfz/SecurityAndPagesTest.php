<?php

namespace Tests\Feature\Turfz;

use App\Models\Booking;

/** NFR-02 (TC-17) and page smoke tests */
class SecurityAndPagesTest extends TurfzTestCase
{
    /** TC-17: a form without a CSRF token is rejected with HTTP 419. */
    public function test_form_without_csrf_token_is_rejected(): void
    {
        $this->app['env'] = 'local'; // the CSRF check is skipped only in the "testing" environment
        $slot = $this->slot($this->arena());

        $this->actingAs($this->player())->post('/bookings', ['time_slot_id' => $slot->id])->assertStatus(419);
        $this->assertSame(0, Booking::count());
    }

    public function test_guest_is_sent_to_login_to_book(): void
    {
        $slot = $this->slot($this->arena());
        $this->post('/bookings', ['time_slot_id' => $slot->id])->assertRedirect('/login');
    }

    public function test_public_and_player_pages_render(): void
    {
        $arena = $this->arena();
        $this->slot($arena);
        foreach (['/', '/showArenas', "/singleArena/{$arena->id}", '/login', '/register', '/terms-of-service', '/privacy-policy', '/up'] as $url) {
            $this->get($url)->assertOk();
        }

        $player = $this->player();
        foreach (['/dashboard', '/viewUserBookings', '/user/profile'] as $url) {
            $this->actingAs($player)->get($url)->assertOk();
        }
    }

    public function test_hidden_turf_page_is_not_public(): void
    {
        $arena = $this->arena(null, 'Westlands', ['is_active' => false]);
        $this->get("/singleArena/{$arena->id}")->assertNotFound();
        $this->actingAs($arena->user)->get("/singleArena/{$arena->id}")->assertOk();
    }
}
