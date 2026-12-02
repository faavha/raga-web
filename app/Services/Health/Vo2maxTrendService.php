<?php

namespace App\Services\Health;

use App\Models\User;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class Vo2maxTrendService
{
    public function summarize(User $user, Carbon $endDate, int $days = 28): array
    {
        if ($days < 1 || $days > 180) {
            throw new InvalidArgumentException('Window must be between 1 and 180 days.');
        }
        $end = $endDate->copy()->startOfDay();
        $start = $end->copy()->subDays(2 * $days - 1);
        $currentStart = $end->copy()->subDays($days - 1)->toDateString();
        $rows = $user->vitalMeasurements()->where('type', 'vo2max')
            ->where('source', 'garmin')->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('date')->get()->groupBy(fn ($row) => $row->date->toDateString());

        $points = [];
        foreach ($rows as $date => $group) {
            if ($group->count() !== 1) {
                continue;
            }
            $value = $group->first()->value;
            if (is_numeric($value) && is_finite((float) $value) && $value > 0) {
                $points[] = ['date' => $date, 'value' => (float) $value];
            }
        }
        return $this->compare($points, $currentStart, $days);
    }

    private function compare(array $points, string $currentStart, int $days): array
    {
        $previous = array_values(array_filter($points, fn ($p) => $p['date'] < $currentStart));
        $current = array_values(array_filter($points, fn ($p) => $p['date'] >= $currentStart));
        $a = $previous ? array_sum(array_column($previous, 'value')) / count($previous) : null;
        $b = $current ? array_sum(array_column($current, 'value')) / count($current) : null;
        $comparable = count($previous) >= 3 && count($current) >= 3;
        return [
            'source' => 'garmin',
            'unit' => 'ml/kg/min',
            'window_days' => $days,
            'previous_sample_days' => count($previous),
            'current_sample_days' => count($current),
            'previous_mean' => $a,
            'current_mean' => $b,
            'latest' => $points ? end($points) : null,
            'change_absolute' => $comparable ? $b - $a : null,
            'change_percent' => $comparable ? 100 * ($b - $a) / $a : null,
            'status' => $comparable ? 'descriptive_comparison' : 'insufficient_observations',
        ];
    }
}
