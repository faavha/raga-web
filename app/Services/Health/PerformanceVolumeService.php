<?php

namespace App\Services\Health;

use App\Models\User;
use App\Models\Workout;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class PerformanceVolumeService
{
    public function summarize(User $user, Carbon $endDate, int $days = 28, ?string $type = null): array
    {
        if ($days < 1 || $days > 366) {
            throw new InvalidArgumentException('Window must be between 1 and 366 days.');
        }

        $end = $endDate->copy()->startOfDay()->addDay();
        $start = $end->copy()->subDays($days);
        $workouts = Workout::query()->where('user_id', $user->id)
            ->where('source', 'garmin')
            ->where('start_date', '>=', $start)
            ->where('start_date', '<', $end)
            ->where('end_date', '<=', $end)
            ->when($type !== null, fn ($query) => $query->where('type', $type))
            ->get();

        $distance = 0.0;
        $duration = 0;
        $distanceCount = 0;
        $durationCount = 0;
        $activeDays = [];
        foreach ($workouts as $workout) {
            $activeDays[$workout->start_date->toDateString()] = true;
            if (is_numeric($workout->distance_meters) && is_finite((float) $workout->distance_meters) && $workout->distance_meters >= 0) {
                $distance += (float) $workout->distance_meters;
                $distanceCount++;
            }
            if ($workout->end_date && $workout->end_date->gt($workout->start_date)) {
                $duration += (int) $workout->start_date->diffInSeconds($workout->end_date);
                $durationCount++;
            }
        }

        return [
            'source' => 'garmin',
            'start_date' => $start->toDateString(),
            'end_date' => $endDate->toDateString(),
            'window_days' => $days,
            'activity_count' => $workouts->count(),
            'observed_active_days' => count($activeDays),
            'distance_meters' => $distanceCount ? $distance : null,
            'elapsed_seconds' => $durationCount ? $duration : null,
            'distance_sample_count' => $distanceCount,
            'duration_sample_count' => $durationCount,
            'sync_coverage' => null,
        ];
    }
}
