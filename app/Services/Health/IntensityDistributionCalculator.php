<?php

namespace App\Services\Health;

use InvalidArgumentException;

class IntensityDistributionCalculator
{
    /**
     * Intervals must be non-overlapping and cover the intended observation window.
     * Each interval contains duration_seconds and representative hr_bpm (nullable).
     * Boundaries are athlete-specific lower bounds for zones 2 through 5.
     * Caller must mark sensor gaps as unknown, not interpolate long gaps.
     */
    public function calculate(array $intervals, array $boundaries): array
    {
        $boundaries = array_values($boundaries);
        if (count($boundaries) !== 4) {
            throw new InvalidArgumentException('Four zone boundaries required.');
        }
        $previous = 0;
        foreach ($boundaries as $boundary) {
            if (!is_numeric($boundary) || !is_finite((float) $boundary) || $boundary <= $previous) {
                throw new InvalidArgumentException('Zone boundaries must be positive and increasing.');
            }
            $previous = $boundary;
        }

        $zones = array_fill(1, 5, 0.0);
        $unknown = 0.0;
        foreach ($intervals as $interval) {
            $seconds = $interval['duration_seconds'] ?? null;
            if (!is_numeric($seconds) || !is_finite((float) $seconds) || $seconds <= 0) {
                throw new InvalidArgumentException('Invalid interval duration.');
            }
            $hr = $interval['hr_bpm'] ?? null;
            if (!is_numeric($hr) || !is_finite((float) $hr) || $hr <= 0) {
                $unknown += $seconds;
                continue;
            }
            $zone = 1;
            foreach ($boundaries as $boundary) {
                if ($hr >= $boundary) {
                    $zone++;
                }
            }
            $zones[$zone] += $seconds;
        }
        $known = array_sum($zones);
        $total = $known + $unknown;

        return [
            'zone_seconds' => $zones,
            'zone_percent_of_known' => array_map(fn ($seconds) => $known > 0 ? 100 * $seconds / $known : null, $zones),
            'known_seconds' => $known,
            'unknown_seconds' => $unknown,
            'total_seconds' => $total,
            'hr_coverage' => $total > 0 ? $known / $total : null,
            'zone_boundaries_bpm' => $boundaries,
        ];
    }
}
