<?php

namespace App\Services\Health;

use App\Models\PersonalBaseline;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Computes and caches a personal mean/standard-deviation baseline per
 * metric over a rolling window, requiring a minimum sample count before
 * considering the data "sufficient" (the spec's condition). Every result
 * is explicitly a personal performance indicator, never a medical
 * reference range — callers must show the disclaimer alongside it.
 */
class PersonalBaselineService
{
    public const DISCLAIMER = 'Indikator performa personal, bukan diagnosis medis.';

    private const MIN_SAMPLES = 7;

    private const WINDOW_DAYS = 30;

    public function __construct(private MetricSeriesService $series) {}

    /**
     * @return array{mean: float, stddev: float, sample_count: int, latest: float|null, percent_diff: float|null}|null
     */
    public function compute(User $user, string $metric, ?Carbon $evaluationDate = null): ?array
    {
        $date = ($evaluationDate ?? Carbon::today())->copy()->startOfDay();
        $points = $this->series->seriesFor($user, $metric, self::WINDOW_DAYS, $date->copy()->subDay());
        $quality = (new DataQualityService)->assess($points, $date->copy()->subDay(), self::WINDOW_DAYS);
        // Ambiguous duplicate days are excluded rather than inflating coverage.
        $points = collect($points)->groupBy('date')->filter(fn ($day) => $day->count() === 1 && is_numeric($day->first()['value'] ?? null) && is_finite((float) $day->first()['value']))
            ->map(fn ($day) => $day->first())->values()->all();

        if (count($points) < self::MIN_SAMPLES) {
            return null;
        }

        $values = array_column($points, 'value');
        $count = count($values);
        $mean = array_sum($values) / $count;
        $variance = array_sum(array_map(fn ($v) => ($v - $mean) ** 2, $values)) / $count;
        $stddev = sqrt($variance);
        $current = $this->series->seriesFor($user, $metric, 1, $date);
        $latest = count($current) === 1 && ($current[0]['date'] ?? null) === $date->toDateString()
            && is_numeric($current[0]['value'] ?? null) && is_finite((float) $current[0]['value'])
            ? (float) $current[0]['value'] : null;

        if ($date->isToday()) {
            PersonalBaseline::updateOrCreate(
            ['user_id' => $user->id, 'metric_type' => $metric, 'window_days' => self::WINDOW_DAYS],
            [
                'mean_value' => $mean,
                'standard_deviation' => $stddev,
                'sample_count' => $count,
                'calculated_at' => now(),
            ]
            );
        }

        $percentDiff = $latest !== null && $mean != 0.0 ? (($latest - $mean) / abs($mean)) * 100 : null;

        return [
            'mean' => $mean,
            'stddev' => $stddev,
            'sample_count' => $count,
            'latest' => $latest,
            'percent_diff' => $percentDiff,
            'coverage' => $quality['coverage'],
            'data_quality' => $quality,
            'window_days' => self::WINDOW_DAYS,
            'evaluation_date' => $date->toDateString(),
        ];
    }
}
