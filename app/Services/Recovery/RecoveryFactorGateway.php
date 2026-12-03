<?php

namespace App\Services\Recovery;

use App\Models\User;
use App\Services\Health\MetricSeriesService;
use App\Services\Health\PersonalBaselineService;
use Illuminate\Support\Carbon;

/**
 * The only piece of the Recovery Engine that touches real data — shapes
 * today's (or any given date's) value plus the user's personal baseline
 * into the plain array format ScoreCalculator expects. The calculators
 * themselves stay pure/DB-free so they're trivial to unit test.
 */
class RecoveryFactorGateway
{
    public function __construct(
        private MetricSeriesService $series,
        private PersonalBaselineService $baseline,
    ) {}

    /** @return array<string, array{value: ?float, baseline_mean: ?float, baseline_stddev: ?float, sample_count: int}> */
    public function recoveryInputs(User $user, Carbon $date): array
    {
        return [
            'sleep' => $this->factorInput($user, 'sleep', $date),
            'hrv' => $this->factorInput($user, 'hrv', $date),
            'resting_hr' => $this->factorInput($user, 'resting_hr', $date),
            // Use the preceding calendar day, not an unfinished day of stress.
            'stress' => $this->factorInput($user, 'stress', $date->copy()->subDay()),
            'training_load' => $this->factorInput($user, 'training_load', $date->copy()->subDay()),
        ];
    }

    /** @return array<string, array{value: ?float, baseline_mean: ?float, baseline_stddev: ?float, sample_count: int}> */
    public function readinessInputs(User $user, Carbon $date): array
    {
        return [
            // Charged minus drained is a daily flow, not a measured reserve.
            // Leave this factor unavailable until a comparable reserve measurement exists.
            'body_battery' => ['value' => null, 'baseline_mean' => null, 'baseline_stddev' => null, 'sample_count' => 0],
            // "Recent activity" = yesterday's training load, compared against the same training-load baseline.
            'recent_activity' => $this->factorInput($user, 'training_load', $date->copy()->subDay(), baselineMetric: 'training_load'),
            'hrv' => $this->factorInput($user, 'hrv', $date),
            'resting_hr' => $this->factorInput($user, 'resting_hr', $date),
        ];
    }

    /** @return array{value: ?float, baseline_mean: ?float, baseline_stddev: ?float, sample_count: int} */
    private function factorInput(User $user, string $metricKey, Carbon $date, ?string $baselineMetric = null): array
    {
        $baseline = $this->baseline->compute($user, $baselineMetric ?? $metricKey, $date);

        // Conservative internal data-quality gate, not a clinical threshold.
        // Require recent evidence and at least half of the reference window.
        $quality = $baseline['data_quality'] ?? [];
        if (($quality['coverage'] ?? 0) < 0.5 || ($quality['age_days'] ?? PHP_INT_MAX) > 6) {
            $baseline = null;
        }

        $points = $this->series->seriesFor($user, $metricKey, 1, $date);
        $matches = collect($points)->where('date', $date->toDateString())->values();
        $point = $matches->count() === 1 ? $matches->first() : null;

        return [
            'value' => $point['value'] ?? null,
            'baseline_mean' => $baseline['mean'] ?? null,
            'baseline_stddev' => $baseline['stddev'] ?? null,
            'sample_count' => $baseline['sample_count'] ?? 0,
        ];
    }
}
