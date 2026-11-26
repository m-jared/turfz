<?php

namespace Tests\Feature\Turfz;

use App\Models\ChatbotInteraction;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/** FR-13, IR-03 — TC-16 */
class ChatbotTest extends TurfzTestCase
{
    /** TC-16: in-scope question answered with live data. */
    public function test_availability_question_is_answered_with_live_data(): void
    {
        config(['turfz.chatbot.classifier_enabled' => true]);
        Http::fake(['*' => Http::response(['intent' => 'check_availability', 'confidence' => 0.94])]);
        $arena = $this->arena(null, 'Westlands', ['name' => 'Westlands Sports Arena']);
        $this->slot($arena, '2026-11-25', 20);

        $this->postJson('/chatbot/message', ['message' => 'Is Westlands Sports Arena free tonight at 8pm?'])
            ->assertOk()
            ->assertJsonPath('intent', 'check_availability')
            ->assertJsonPath('source', 'classifier')
            ->assertJsonPath('actions.0.label', 'Book now')
            ->assertJsonFragment(['answered' => true]);

        $this->assertStringContainsString('Yes!', ChatbotInteraction::first()->response);
    }

    /** TC-16: out-of-scope / low-confidence messages get suggested questions instead of a guess. */
    public function test_out_of_scope_and_low_confidence_get_suggestions(): void
    {
        config(['turfz.chatbot.classifier_enabled' => true]);
        Http::fake(['*' => Http::response(['intent' => 'get_price', 'confidence' => 0.41])]);

        $this->postJson('/chatbot/message', ['message' => 'Can I pay with M-Pesa?'])
            ->assertOk()->assertJsonPath('intent', 'out_of_scope')->assertJsonPath('answered', false)
            ->assertJsonCount(4, 'suggestions');
    }

    /** TC-16: classifier stopped → keyword fallback. */
    public function test_keyword_fallback_when_classifier_is_unavailable(): void
    {
        config(['turfz.chatbot.classifier_enabled' => true]);
        Http::fake(fn () => throw new ConnectionException('timed out'));
        $this->arena(null, 'Westlands', ['name' => 'Westlands Sports Arena', 'price_per_hour' => 4000]);

        $this->postJson('/chatbot/message', ['message' => 'bei ni ngapi Westlands Sports Arena?'])
            ->assertOk()->assertJsonPath('intent', 'get_price')->assertJsonPath('source', 'keyword')
            ->assertJsonFragment(['reply' => 'Westlands Sports Arena charges KES 4,000 per hour.']);
    }

    public function test_timeout_is_three_seconds(): void
    {
        $this->assertSame(3, config('turfz.chatbot.timeout_seconds'));
        $this->assertSame(0.60, config('turfz.chatbot.confidence_threshold'));
    }

    public function test_entity_parsing(): void
    {
        $bot = app(\App\Services\ChatbotService::class);
        $this->assertSame('20:00:00', $bot->parseTime('free at 8pm?'));
        $this->assertSame('20:00:00', $bot->parseTime('saa mbili usiku'));
        $this->assertSame('09:00:00', $bot->parseTime('saa tatu asubuhi'));
        $this->assertSame('2026-11-26', $bot->parseDate('kesho')->toDateString());
        $this->assertSame('2026-11-28', $bot->parseDate('this saturday')->toDateString());
        $this->assertSame('2026-11-28', $bot->parseDate('jumamosi')->toDateString());
    }
}
