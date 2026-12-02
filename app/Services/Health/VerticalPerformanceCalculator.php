<?php

namespace App\Services\Health;

class VerticalPerformanceCalculator
{
    /**
     * Inputs describe a preclassified uphill or downhill interval.
     * Horizontal distance is not three-dimensional route length.
     * Duration and HR must refer to the same interval.
     */
    public function calculate(float $horizontalMeters, float $verticalChangeMeters, float $elapsedSeconds, ?float $averageHr = null): ?array
    {
        foreach ([$horizontalMeters, $verticalChangeMeters, $elapsedSeconds] as $value) {
            if (!is_finite($value)) {
                return null;
            }
        }

        if ($horizontalMeters <= 0 || $elapsedSeconds <= 0 || $verticalChangeMeters == 0) {
            return null;
        }

        $hr = $averageHr !== null && is_finite($averageHr) && $averageHr > 0 ? $averageHr : null;

        return [
            'direction' => $verticalChangeMeters > 0 ? 'uphill' : 'downhill',
            'net_vertical_change_meters' => $verticalChangeMeters,
            'net_grade_percent' => 100 * $verticalChangeMeters / $horizontalMeters,
            'vertical_speed_m_per_hour' => abs($verticalChangeMeters) * 3600 / $elapsedSeconds,
            'horizontal_speed_m_per_hour' => $horizontalMeters * 3600 / $elapsedSeconds,
            'elapsed_seconds' => $elapsedSeconds,
            'average_hr_bpm' => $hr,
        ];
    }
}
