<?php

namespace App\Services\Health;

class AerobicEfficiencyCalculator
{
    /**
     * Inputs must describe the same steady effort interval.
     * This is a descriptive ratio, not VO2max or a validated fitness score.
     * Comparisons require similar terrain, conditions and intensity.
     */
    public function calculate(?float $distanceMeters, ?float $durationSeconds, ?float $averageHeartRate): ?array
    {
        foreach ([$distanceMeters, $durationSeconds, $averageHeartRate] as $value) {
            if ($value === null || !is_finite($value) || $value <= 0) {
                return null;
            }
        }

        $speed = $distanceMeters / $durationSeconds * 60;
        return [
            'speed_m_per_min' => $speed,
            'pace_seconds_per_km' => $durationSeconds / $distanceMeters * 1000,
            'average_hr_bpm' => $averageHeartRate,
            'meters_per_heartbeat' => $speed / $averageHeartRate,
        ];
    }
}
