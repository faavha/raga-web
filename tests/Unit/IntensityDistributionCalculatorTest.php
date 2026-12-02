<?php

namespace Tests\Unit;

use App\Services\Health\IntensityDistributionCalculator;
use PHPUnit\Framework\TestCase;
use InvalidArgumentException;

class IntensityDistributionCalculatorTest extends TestCase
{
    public function test_time_weighted_zones_and_missing_data(): void
    {
        $result = (new IntensityDistributionCalculator)->calculate([
            ['duration_seconds' => 60, 'hr_bpm' => 110],
            ['duration_seconds' => 120, 'hr_bpm' => 120],
            ['duration_seconds' => 30, 'hr_bpm' => 170],
            ['duration_seconds' => 90, 'hr_bpm' => null],
        ], [120, 140, 155, 170]);
        $this->assertEquals([1 => 60, 2 => 120, 3 => 0, 4 => 0, 5 => 30], $result['zone_seconds']);
        $this->assertEqualsWithDelta(0.7, $result['hr_coverage'], 0.000001);
        $this->assertEqualsWithDelta(100, array_sum($result['zone_percent_of_known']), 0.000001);
        $this->assertEquals(90, $result['unknown_seconds']);
    }

    public function test_no_valid_hr_does_not_produce_zone_percentages(): void
    {
        $result = (new IntensityDistributionCalculator)->calculate([
            ['duration_seconds' => 60, 'hr_bpm' => 0],
        ], [120, 140, 155, 170]);
        $this->assertEquals(0, $result['hr_coverage']);
        $this->assertNull($result['zone_percent_of_known'][1]);
    }

    public function test_invalid_boundaries_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new IntensityDistributionCalculator)->calculate([], [120, 140, 140, 170]);
    }
}
