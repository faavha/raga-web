<?php

namespace App\Services\Health;

/**
 * Experimental review rules, not a validated fatigue model or medical clearance.
 * History contains only preceding calendar days; missing days are not rest.
 */
class RecoveryEvidence
{
    public function assess(?array $today, array $previousDays, array $safety, bool $symptoms = false): array
    {
        $current = $this->classify($today);
        $history = array_map(fn ($day) => $this->classify($day), array_slice($previousDays, 0, 6));
        $observed = count(array_filter($history, fn ($day) => $day !== 'unknown'));
        $concerns = count(array_filter($history, fn ($day) => $day === 'concern'));
        $status = match (true) {
            in_array($safety['status'] ?? null, ['urgent_assessment', 'clinical_review'], true), $symptoms => 'medical_review',
            ($safety['status'] ?? null) !== 'no_reported_flags', $current === 'unknown' => 'check_in_required',
            $current === 'concern', $concerns >= 3 => 'review_recovery',
            default => 'review_plan',
        };

        return [
            'subjective' => ['status' => $current],
            'fatigue' => [
                'status' => $current === 'unknown' ? 'unknown' : ($current === 'concern' ? 'reported_concern' : 'no_current_concern_reported'),
                'previous_six_days_observed' => $observed,
                'previous_six_days_with_concern' => $concerns,
                'repeated_concern' => $concerns >= 3 ? true : ($observed === 6 ? false : null),
                'physiological_fatigue' => null,
            ],
            'readiness_review' => ['status' => $status, 'automatic_workout' => null, 'medical_clearance' => false],
            'rule_version' => 'subjective-review-v1',
        ];
    }

    private function classify(?array $day): string
    {
        foreach (['sleep_quality', 'energy', 'soreness', 'mood', 'motivation'] as $key) {
            $value = $day[$key] ?? null;
            if (! is_numeric($value) || ! in_array((float) $value, [1.0, 2.0, 3.0, 4.0, 5.0], true)) {
                return 'unknown';
            }
        }

        return $day['energy'] <= 2 || $day['sleep_quality'] <= 2 || $day['soreness'] >= 4
            || $day['mood'] <= 2 || $day['motivation'] <= 2 ? 'concern' : 'no_concern_reported';
    }
}
