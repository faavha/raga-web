<?php

namespace App\Services\Health;

use Illuminate\Support\Carbon;

class DataQualityService
{
    public function assess(array $points, Carbon $end, int $days = 30): array
    {
        $days = max(1, $days);
        $end = $end->copy()->startOfDay();
        $start = $end->copy()->subDays($days - 1);
        $groups = collect($points)->filter(fn ($p) =>
            isset($p['date']) && $p['date'] >= $start->toDateString()
            && $p['date'] <= $end->toDateString()
        )->groupBy('date');
        $valid = $groups->filter(fn ($group) => $group->count() === 1
            && is_numeric($group->first()['value'] ?? null)
            && is_finite((float) $group->first()['value']));
        $count = $valid->count();
        $latest = $valid->keys()->sort()->last();
        $coverage = $count / $days;

        return [
            'valid_days' => $count,
            'missing_days' => $days - $groups->count(),
            'invalid_days' => $groups->count() - $count,
            'window_days' => $days,
            'coverage' => $coverage,
            'latest_date' => $latest,
            'age_days' => $latest === null ? null : (int) Carbon::parse($latest)->diffInDays($end),
            'coverage_status' => match (true) {
                $count < 7 => 'insufficient',
                $coverage < 0.5 => 'limited',
                $coverage < 0.8 => 'moderate',
                default => 'high',
            },
        ];
    }
}
