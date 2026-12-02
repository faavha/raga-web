<?php

namespace Tests\Unit;

use App\Services\Health\TerrainClassifier;
use PHPUnit\Framework\TestCase;

class TerrainClassifierTest extends TestCase
{
    public function test_terrain_boundaries(): void
    {
        $classifier = new TerrainClassifier;
        foreach ([-16 => 'steep_downhill', -15 => 'downhill', -5 => 'downhill',
            -4 => 'relatively_flat', 0 => 'relatively_flat', 4 => 'relatively_flat',
            5 => 'uphill', 15 => 'uphill', 16 => 'steep_uphill'] as $grade => $expected) {
            $result = $classifier->classify(100, $grade);
            $this->assertSame($expected, $result['terrain']);
            $this->assertEqualsWithDelta($grade, $result['grade_percent'], 0.000001);
        }
    }

    public function test_short_or_invalid_intervals_are_not_classified(): void
    {
        $classifier = new TerrainClassifier;
        $this->assertNull($classifier->classify(49, 5));
        $this->assertNull($classifier->classify(0, 5));
        $this->assertNull($classifier->classify(100, NAN));
    }
}
