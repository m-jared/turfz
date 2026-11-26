<?php

namespace Tests\Feature\Turfz;

use App\Models\Arena;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

abstract class TurfzTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Fixed "now": Wednesday 25 Nov 2026, 10:00 Nairobi time.
        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Africa/Nairobi'));
        config(['turfz.chatbot.classifier_enabled' => false]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function owner(array $attrs = []): User
    {
        return User::factory()->owner()->create($attrs);
    }

    protected function player(array $attrs = []): User
    {
        return User::factory()->player()->create($attrs);
    }

    protected function arena(?User $owner = null, string $area = 'Westlands', array $attrs = []): Arena
    {
        return Arena::factory()->at($area)->create(['user_id' => ($owner ?? $this->owner())->id] + $attrs);
    }

    protected function slot(Arena $arena, string $date = '2026-11-28', int $hour = 18, array $attrs = []): TimeSlot
    {
        return TimeSlot::factory()->at($date, $hour)->create(['arena_id' => $arena->id, 'price' => $arena->price_per_hour] + $attrs);
    }
}
