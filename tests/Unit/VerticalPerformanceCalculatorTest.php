<?php

namespace Tests\Unit;

use App\Services\Health\VerticalPerformanceCalculator;
use PHPUnit\Framework\TestCase;

class VerticalPerformanceCalculatorTest extends TestCase
{
    public function test_uphill_interval(): void
    {
        $result = (new VerticalPerformanceCalculator)->calculate(2000, 400, 2400, 145);
        $this->assertSame('uphill', $result['direction']);
        $this->assertEqualsWithDelta(20, $result['net_grade_percent'], 0.000001);
        $this->assertEqualsWithDelta(600, $result['vertical_speed_m_per_hour'], 0.000001);
        $this->assertEqualsWithDelta(3000, $result['horizontal_speed_m_per_hour'], 0.000001);
    }

    public function test_downhill_interval_preserves_signed_grade(): void
    {
        $result = (new VerticalPerformanceCalculator)->calculate(2000, -400, 1200);
        $this->assertSame('downhill', $result['direction']);
        $this->assertEqualsWithDelta(-20, $result['net_grade_percent'], 0.000001);
        $this->assertEqualsWithDelta(1200, $result['vertical_speed_m_per_hour'], 0.000001);
        $this->assertNull($result['average_hr_bpm']);
    }

    public function test_invalid_intervals(): void
    {
        $calculator = new VerticalPerformanceCalculator;
        $this->assertNull($calculator->calculate(0, 400, 2400));
        $this->assertNull($calculator->calculate(2000, 400, 0));
        $this->assertNull($calculator->calculate(2000, 0, 2400));
        $this->assertNull($calculator->calculate(2000, INF, 2400));
    }
}
