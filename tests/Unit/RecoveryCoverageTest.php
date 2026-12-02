<?php

namespace Tests\Unit;

use App\Services\Recovery\RecoveryScoreCalculator;
use PHPUnit\Framework\TestCase;

class RecoveryCoverageTest extends TestCase
{
    public function test_missing_data_does_not_produce_interpretable_score(): void
    {
        $result = (new RecoveryScoreCalculator)->calculate([]);
        $this->assertSame(40, $result['score']);
        $this->assertEquals(0, $result['data_coverage']);
        $this->assertNull($result['interpretable_score']);
    }

    public function test_missing_sleep_and_hrv_limits_recovery_interpretation(): void
    {
        $input = ['value' => 50, 'baseline_mean' => 50, 'baseline_stddev' => 5, 'sample_count' => 20];
        $result = (new RecoveryScoreCalculator)->calculate(array_fill_keys(['resting_hr', 'stress', 'training_load'], $input));
        $this->assertEqualsWithDelta(30 / 65, $result['data_coverage'], 0.00001);
        $this->assertNull($result['interpretable_score']);
    }

    public function test_complete_neutral_observations_are_distinct_from_missing_data(): void
    {
        $input = ['value' => 50, 'baseline_mean' => 50, 'baseline_stddev' => 5, 'sample_count' => 20];
        $result = (new RecoveryScoreCalculator)->calculate(array_fill_keys(['sleep', 'hrv', 'resting_hr', 'stress', 'training_load'], $input));
        $this->assertEquals(1, $result['data_coverage']);
        $this->assertSame(40, $result['interpretable_score']);
    }
}
