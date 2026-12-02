<?php

namespace Tests\Unit;

use App\Services\Health\AerobicEfficiencyCalculator;
use PHPUnit\Framework\TestCase;

class AerobicEfficiencyCalculatorTest extends TestCase
{
    public function test_speed_per_heartbeat(): void
    {
        $result = (new AerobicEfficiencyCalculator)->calculate(6000, 3600, 125);
        $this->assertEqualsWithDelta(100, $result['speed_m_per_min'], 0.000001);
        $this->assertEqualsWithDelta(600, $result['pace_seconds_per_km'], 0.000001);
        $this->assertEqualsWithDelta(0.8, $result['meters_per_heartbeat'], 0.000001);
    }

    public function test_invalid_or_missing_inputs_are_not_scores(): void
    {
        $calculator = new AerobicEfficiencyCalculator;
        $this->assertNull($calculator->calculate(6000, 3600, null));
        $this->assertNull($calculator->calculate(6000, 0, 125));
        $this->assertNull($calculator->calculate(-1, 3600, 125));
        $this->assertNull($calculator->calculate(6000, 3600, INF));
    }
}
