<?php

namespace App\Services\Health;

class EnduranceDecouplingCalculator
{
    /**
     * Compare two equal-duration steady intervals on comparable terrain.
     * Caller must verify terrain, effort, sensor quality and warm-up exclusion.
     * Positive decoupling means lower speed per heartbeat in the second interval.
     * Not a diagnostic or validated readiness threshold.
     */
    public function calculate(array $first, array $second, bool $comparable): ?array
    {
        if (!$comparable) {
            return null;
        }

        foreach ([$first, $second] as $interval) {
            foreach (['distance_meters', 'duration_seconds', 'average_hr_bpm'] as $key) {
                $value = $interval[$key] ?? null;
                if (!is_numeric($value) || !is_finite((float) $value) || $value <= 0) {
                    return null;
                }
            }
        }

        if ((float) $first['duration_seconds'] !== (float) $second['duration_seconds']) {
            return null;
        }

        $a = $first['distance_meters'] / $first['duration_seconds'] * 60 / $first['average_hr_bpm'];
        $b = $second['distance_meters'] / $second['duration_seconds'] * 60 / $second['average_hr_bpm'];

        if (!is_finite($a) || !is_finite($b) || $a <= 0 || $b <= 0) {
            return null;
        }

        return [
            'first_meters_per_heartbeat' => $a,
            'second_meters_per_heartbeat' => $b,
            'efficiency_decline_percent' => 100 * (1 - $b / $a),
            'heart_rate_change_bpm' => $second['average_hr_bpm'] - $first['average_hr_bpm'],
            'heart_rate_change_percent' => 100 * ($second['average_hr_bpm'] / $first['average_hr_bpm'] - 1),
        ];
    }
}
