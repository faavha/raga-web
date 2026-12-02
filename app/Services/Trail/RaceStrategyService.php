<?php
namespace App\Services\Trail;

use App\Models\RaceTarget;

class RaceStrategyService
{
    public function summarize(RaceTarget $race): array
    {
        $course = $race->course;
        $distance = $course['distance_m'] ?? null;
        $groups = [];
        foreach ($course['terrain'] ?? [] as $interval) {
            $grade = $interval['grade_percent'];
            $type = match (true) {
                $grade >= 15 => 'steep_uphill',
                $grade >= 5 => 'uphill',
                $grade <= -15 => 'steep_downhill',
                $grade <= -5 => 'downhill',
                default => 'rolling',
            };
            $last = array_key_last($groups);
            if ($last !== null && $groups[$last]['type'] === $type && $groups[$last]['end_m'] === $interval['start_m'] && isset($interval['segment']) && $groups[$last]['segment'] === $interval['segment']) {
                $groups[$last]['end_m'] = $interval['end_m'];
            } else {
                $groups[] = ['type'=>$type,'start_m'=>$interval['start_m'],'end_m'=>$interval['end_m'],'segment'=>$interval['segment'] ?? null];
            }
        }
        return [
            'segments'=>$groups,
            'cutoff_pace_seconds_per_km'=>$distance > 0 && $race->cutoff_minutes ? $race->cutoff_minutes*60000/$distance : null,
            'target_pace_seconds_per_km'=>$distance > 0 && $race->target_minutes ? $race->target_minutes*60000/$distance : null,
            'classified_distance_m'=>array_sum(array_map(fn($g)=>max(0,$g['end_m']-$g['start_m']),$groups)),
        ];
    }
}
