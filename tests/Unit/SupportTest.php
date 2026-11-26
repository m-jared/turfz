<?php

namespace Tests\Unit;

use App\Services\SchedulingAssistant;
use App\Support\Geo;
use App\Support\Phone;
use PHPUnit\Framework\TestCase;

class SupportTest extends TestCase
{
    /** DR-02 */
    public function test_phone_numbers_are_normalised_to_254_format(): void
    {
        $this->assertSame('+254712345678', Phone::normalize('0712 345 678'));
        $this->assertSame('+254712345678', Phone::normalize('+254-712-345-678'));
        $this->assertSame('+254712345678', Phone::normalize('254712345678'));
        $this->assertSame('+254110123456', Phone::normalize('0110 123 456'));
        $this->assertNull(Phone::normalize('12345'));
        $this->assertNull(Phone::normalize('0812345678'));
    }

    /** IR-04: Westlands to Nairobi CBD is about 2.4 km. */
    public function test_haversine_distance(): void
    {
        $this->assertEqualsWithDelta(2.4, Geo::haversine(-1.2676, 36.8108, -1.2864, 36.8172), 0.3);
        $this->assertSame(0.0, Geo::haversine(-1.3, 36.8, -1.3, 36.8));
    }

    /** FR-14: simple exponential smoothing with alpha 0.3. */
    public function test_exponential_smoothing(): void
    {
        $this->assertNull(SchedulingAssistant::smooth([], 0.3));
        $this->assertEqualsWithDelta(1.0, SchedulingAssistant::smooth([1, 1, 1], 0.3), 1e-9);
        // 0 → 0.3*1 + 0.7*0 = 0.3 → 0.3*1 + 0.7*0.3 = 0.51
        $this->assertEqualsWithDelta(0.51, SchedulingAssistant::smooth([0, 1, 1], 0.3), 1e-9);
    }
}
