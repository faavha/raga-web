<?php

namespace App\Services\Health;

use InvalidArgumentException;

class TerrainClassifier
{
    /**
     * Requires preprocessed horizontal distance and net elevation change.
     * Raw GPS points must be cleaned and aggregated upstream.
     */
    public function classify(float $horizontalMeters, float $elevationChangeMeters, float $moderate = 5, float $steep = 15, float $minimumMeters = 50): ?array
    {
        if (!is_finite($moderate) || !is_finite($steep) || !is_finite($minimumMeters)
            || $moderate <= 0 || $steep <= $moderate || $minimumMeters <= 0) {
            throw new InvalidArgumentException('Invalid terrain thresholds.');
        }
        if (!is_finite($horizontalMeters) || !is_finite($elevationChangeMeters) || $horizontalMeters < $minimumMeters) {
            return null;
        }
        $grade = 100 * $elevationChangeMeters / $horizontalMeters;
        if (!is_finite($grade)) {
            return null;
        }

        return [
            'grade_percent' => $grade,
            'terrain' => match (true) {
                $grade > $steep => 'steep_uphill',
                $grade >= $moderate => 'uphill',
                $grade < -$steep => 'steep_downhill',
                $grade <= -$moderate => 'downhill',
                default => 'relatively_flat',
            },
            'horizontal_meters' => $horizontalMeters,
            'net_elevation_change_meters' => $elevationChangeMeters,
        ];
    }
}
