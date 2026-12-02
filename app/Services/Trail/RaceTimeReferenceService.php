<?php
namespace App\Services\Trail;

use App\Models\RaceTarget;
use App\Models\Workout;
use Illuminate\Support\Carbon;

class RaceTimeReferenceService {
    public function summarize(RaceTarget $race, Carbon $asOf): array {
        $course = $race->course;
        $distance = $course['distance_m'] ?? null;
        $gain = $course['gain_m'] ?? null;
        $loss = $course['loss_m'] ?? null;
        $result = ['status'=>'insufficient_evidence','count'=>0,'fastest_minutes'=>null,'median_minutes'=>null,'slowest_minutes'=>null];
        if (!$distance || $gain === null || $loss === null) return $result;
        $end = $asOf->copy()->startOfDay()->addDay();
        $sessions = Workout::query()->where('user_id',$race->user_id)->where('source','garmin')
            ->whereIn('type',['running','trail_running'])->where('start_date','>=',$end->copy()->subDays(84))
            ->where('start_date','<',$end)->where('end_date','<=',$end)->get();
        $times = [];
        foreach ($sessions as $w) {
            if (!$w->end_date || !$w->end_date->gt($w->start_date)) continue;
            $d=$w->distance_meters; $g=$w->elevation_gain_meters; $l=$w->elevation_loss_meters;
            if (!is_numeric($d) || !is_numeric($g) || !is_numeric($l) || $d<=0 || $g<0 || $l<0) continue;
            if (abs($d-$distance)>0.15*$distance || abs($g-$gain)>max(30,0.20*$gain) || abs($l-$loss)>max(30,0.20*$loss)) continue;
            $times[]=$w->start_date->diffInSeconds($w->end_date)/60;
        }
        $result['count']=count($times);
        if (count($times)<3) return $result;
        sort($times);
        $n=count($times); $mid=intdiv($n,2);
        return ['status'=>'historical_reference','count'=>$n,'fastest_minutes'=>round($times[0]),'median_minutes'=>round($n%2?$times[$mid]:($times[$mid-1]+$times[$mid])/2),'slowest_minutes'=>round($times[$n-1])];
    }
}
