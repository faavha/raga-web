<?php

namespace Tests\Unit;

use App\Services\Health\EnduranceDecouplingCalculator;
use PHPUnit\Framework\TestCase;

class EnduranceDecouplingCalculatorTest extends TestCase
{
    private function interval(float $hr = 135, float $distance = 4000, float $duration = 2160): array
    {
        return ['distance_meters' => $distance, 'duration_seconds' => $duration, 'average_hr_bpm' => $hr];
    }

    public function test_constant_speed_with_rising_heart_rate(): void
    {
        $result = (new EnduranceDecouplingCalculator)->calculate($this->interval(), $this->interval(150), true);
        $this->assertEqualsWithDelta(10, $result['efficiency_decline_percent'], 0.000001);
        $this->assertEqualsWithDelta(15, $result['heart_rate_change_bpm'], 0.000001);
        $this->assertEqualsWithDelta(100 / 9, $result['heart_rate_change_percent'], 0.000001);
    }

    public function test_equal_and_improved_efficiency(): void
    {
        $calculator = new EnduranceDecouplingCalculator;
        $this->assertEqualsWithDelta(0, $calculator->calculate($this->interval(), $this->interval(), true)['efficiency_decline_percent'], 0.000001);
        $this->assertEqualsWithDelta(-10, $calculator->calculate($this->interval(), $this->interval(135, 4400), true)['efficiency_decline_percent'], 0.000001);
    }

    public function test_rejects_incomparable_or_invalid_data(): void
    {
        $calculator = new EnduranceDecouplingCalculator;
        $this->assertNull($calculator->calculate($this->interval(), $this->interval(), false));
        $this->assertNull($calculator->calculate($this->interval(), $this->interval(0), true));
        $this->assertNull($calculator->calculate($this->interval(), $this->interval(135, 4000, 1800), true));
        $this->assertNull($calculator->calculate($this->interval(), [], true));
    }
}
