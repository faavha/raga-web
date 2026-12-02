<?php

namespace App\Services\Health;

use App\Models\User;
use Illuminate\Support\Carbon;

class StrengthExposureService
{
    public function __construct(private PerformanceVolumeService $volume) {}

    public function summarize(User $user, Carbon $endDate, int $days = 28): array
    {
        $observed = $this->volume->summarize($user, $endDate, $days, 'strength_training');

        return [
            'source' => 'garmin',
            'activity_type' => 'strength_training',
            'window_days' => $days,
            'start_date' => $observed['start_date'],
            'end_date' => $observed['end_date'],
            'session_count' => $observed['activity_count'],
            'observed_active_days' => $observed['observed_active_days'],
            'recorded_duration_seconds' => $observed['elapsed_seconds'],
            'duration_sample_count' => $observed['duration_sample_count'],
            'sessions_per_week' => $observed['activity_count'] * 7 / $days,
            'sync_coverage' => null,
            'mechanical_load' => null,
            'exercise_details_status' => 'not_imported',
            'status' => 'observed_only',
        ];
    }
}
