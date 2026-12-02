<?php

namespace Tests\Unit;

use App\Services\Health\DataQualityService;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class DataQualityServiceTest extends TestCase
{
    public function test_coverage_excludes_duplicates_invalid_values_and_future_dates(): void
    {
        $quality = (new DataQualityService)->assess([
            ['date' => '2026-12-01', 'value' => 0],
            ['date' => '2026-11-30', 'value' => 55],
            ['date' => '2026-11-30', 'value' => 56],
            ['date' => '2026-11-29', 'value' => null],
            ['date' => '2026-12-03', 'value' => 60],
        ], Carbon::parse('2026-12-02'));

        $this->assertSame(1, $quality['valid_days']);
        $this->assertSame(2, $quality['invalid_days']);
        $this->assertSame(27, $quality['missing_days']);
        $this->assertSame('2026-12-01', $quality['latest_date']);
        $this->assertSame(1, $quality['age_days']);
        $this->assertSame('insufficient', $quality['coverage_status']);
    }

    public function test_empty_data_has_no_freshness(): void
    {
        $quality = (new DataQualityService)->assess([], Carbon::parse('2026-12-02'));
        $this->assertSame(0, $quality['valid_days']);
        $this->assertSame(30, $quality['missing_days']);
        $this->assertNull($quality['age_days']);
    }
}
