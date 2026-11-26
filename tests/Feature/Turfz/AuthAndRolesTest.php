<?php

namespace Tests\Feature\Turfz;

use App\Actions\Jetstream\DeleteUser;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;

/** FR-01, FR-02, DR-02, DR-03 — TC-01 to TC-04 */
class AuthAndRolesTest extends TurfzTestCase
{
    private function registration(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Brian Otieno', 'role' => 'player', 'phone' => '0712 345 678',
            'email' => 'brian@example.com', 'password' => 'password123', 'password_confirmation' => 'password123',
            'terms' => true,
        ], $overrides);
    }

    /** TC-01 */
    public function test_player_and_owner_can_register_and_must_verify_email(): void
    {
        Notification::fake();

        $this->post('/register', $this->registration())->assertRedirect();
        $player = User::where('email', 'brian@example.com')->first();
        $this->assertSame('player', $player->role);
        $this->assertSame('+254712345678', $player->phone);
        Notification::assertSentTo($player, VerifyEmail::class);

        // Unverified users cannot reach protected pages.
        $this->get('/dashboard')->assertRedirect('/email/verify');

        auth('web')->logout();
        $this->post('/register', $this->registration(['email' => 'owner@example.com', 'role' => 'owner', 'phone' => '+254 722 000 111']));
        $this->assertSame('owner', User::where('email', 'owner@example.com')->value('role'));
    }

    /** TC-02 */
    public function test_invalid_registration_is_rejected_without_creating_an_account(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post('/register', $this->registration([
            'email' => 'taken@example.com', 'phone' => '12345', 'password' => 'abc12', 'password_confirmation' => 'abc12',
        ]))->assertSessionHasErrors(['email', 'phone', 'password']);

        $this->post('/register', $this->registration(['role' => 'admin', 'email' => 'x@example.com']))
            ->assertSessionHasErrors('role');

        $this->assertSame(1, User::count());
    }

    /** TC-03 */
    public function test_login_succeeds_fails_and_is_throttled(): void
    {
        $user = $this->player(['email' => 'p@example.com']);

        $this->post('/login', ['email' => 'p@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'p@example.com', 'password' => 'wrong']);
        }
        $this->post('/login', ['email' => 'p@example.com', 'password' => 'password'])->assertStatus(429);

        $this->travel(2)->minutes();
        $this->post('/login', ['email' => 'p@example.com', 'password' => 'password']);
        $this->assertAuthenticatedAs($user);
    }

    /** TC-04 */
    public function test_player_cannot_open_owner_pages_and_owner_cannot_book(): void
    {
        $this->actingAs($this->player())->get('/owner/dashboard')->assertForbidden();
        $this->actingAs($this->player())->get('/owner/arenas/create')->assertForbidden();

        $slot = $this->slot($this->arena());
        $this->actingAs($this->owner())->post('/bookings', ['time_slot_id' => $slot->id])->assertForbidden();
    }

    /** DR-03 */
    public function test_deleting_an_account_with_bookings_anonymises_it_and_keeps_bookings(): void
    {
        $player = $this->player(['name' => 'Jane Doe', 'phone' => '+254711111111']);
        $slot = $this->slot($this->arena());
        Booking::factory()->forSlot($slot)->create(['user_id' => $player->id]);

        app(DeleteUser::class)->delete($player);

        $player->refresh();
        $this->assertSame('Deleted user', $player->name);
        $this->assertSame('', $player->phone);
        $this->assertStringEndsWith('@deleted.turfz.invalid', $player->email);
        $this->assertSame(1, Booking::count());

        $fresh = $this->player();
        app(DeleteUser::class)->delete($fresh);
        $this->assertNull(User::find($fresh->id));
    }
}
