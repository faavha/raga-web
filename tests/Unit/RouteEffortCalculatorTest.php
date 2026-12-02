<?php

namespace Tests\Unit;

use App\Services\Health\RouteEffortCalculator;
use PHPUnit\Framework\TestCase;

class RouteEffortCalculatorTest extends TestCase
{
    public function test_mountain_route_descriptors(): void
    {
        $result = (new RouteEffortCalculator)->calculate(15000, 1200, 900);
        $this->assertEqualsWithDelta(27, $result['km_effort'], 0.000001);
        $this->assertEqualsWithDelta(80, $result['ascent_density_m_per_km'], 0.000001);
        $this->assertEqualsWithDelta(60, $result['descent_density_m_per_km'], 0.000001);
    }

    public function test_missing_is_not_zero(): void
    {
        $calculator = new RouteEffortCalculator;
        $this->assertNull($calculator->calculate(15000, null, null)['km_effort']);
        $this->assertEqualsWithDelta(15, $calculator->calculate(15000, 0, 0)['km_effort'], 0.000001);
        $this->assertNull($calculator->calculate(0, 0, 0)['ascent_density_m_per_km']);
        $this->assertNull($calculator->calculate(15000, -1, 0)['km_effort']);
    }
}
