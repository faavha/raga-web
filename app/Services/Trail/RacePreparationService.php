<?php
namespace App\Services\Trail;

use App\Models\RaceTarget;
use App\Models\Workout;
use Illuminate\Support\Carbon;

class RacePreparationService {
    public function summarize(RaceTarget $race, Carbon $asOf): array {
        $end = $asOf->copy()->startOfDay()->addDay();
        $start = $end->copy()->subDays(84);
        $workouts = Workout::query()->where('user_id',$race->user_id)
            ->where('source','garmin')->whereIn('type',['running','trail_running'])
            ->where('start_date','>=',$start)->where('start_date','<',$end)
            ->where('end_date','<=',$end)->get();
        $metrics = [];
        foreach (['distance_meters','elevation_gain_meters','elevation_loss_meters'] as $field) {
            $values = $workouts->pluck($field)->filter(fn($v)=>is_numeric($v) && is_finite((float)$v) && $v>=0);
            $metrics[$field] = ['max'=>$values->isEmpty()?null:(float)$values->max(),'count'=>$values->count()];
        }
        $durations = $workouts->filter(fn($w)=>$w->end_date && $w->end_date->gt($w->start_date))
            ->map(fn($w)=>$w->start_date->diffInSeconds($w->end_date));
        return [
            'window_days'=>84,'start_date'=>$start->toDateString(),'end_date'=>$asOf->toDateString(),
            'activity_count'=>$workouts->count(),'metrics'=>$metrics,
            'longest_elapsed_seconds'=>$durations->isEmpty()?null:$durations->max(),
            'race_distance_m'=>$race->course['distance_m'] ?? $race->distance_km*1000,
            'race_gain_m'=>$race->course['gain_m'] ?? null,
            'race_loss_m'=>$race->course['loss_m'] ?? null,
            'sync_coverage'=>null,
        ];
    }
}
