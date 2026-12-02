<?php

namespace App\Services\Health;

use App\Models\User;
use Illuminate\Support\Carbon;

class PerformanceProfileService
{
    public function __construct(
        private PerformanceVolumeService $volume,
        private Vo2maxTrendService $vo2max,
    ) {}

    public function forDate(User $user, Carbon $date, ?string $activityType = null): array
    {
        $current = $this->volume->summarize($user, $date, 28, $activityType);
        $previous = $this->volume->summarize($user, $date->copy()->subDays(28), 28, $activityType);

        return [
            'as_of_date' => $date->toDateString(),
            'source' => 'garmin',
            'activity_type_filter' => $activityType,
            'volume' => [
                'current' => $current,
                'previous' => $previous,
                'status' => 'observed_only_sync_coverage_unknown',
            ],
            'vo2max' => $this->vo2max->summarize($user, $date, 28),
            'vo2max_scope' => 'all_garmin_vo2max_observations',
            'aerobic_efficiency' => ['status' => 'interval_processing_pending'],
            'vertical_performance' => ['status' => 'interval_processing_pending'],
            'terrain_distribution' => ['status' => 'interval_processing_pending'],
            'endurance_decoupling' => ['status' => 'interval_processing_pending'],
            'intensity_distribution' => ['status' => 'interval_processing_pending'],
            'fitness_score' => null,
        ];
    }
}
