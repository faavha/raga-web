<?php
namespace App\Services\Training;

use App\Models\RaceTarget;
use Illuminate\Support\Carbon;

class AdaptiveTrainingAdvisor
{
    public function advise(RaceTarget $race, Carbon $date, array $state): array
    {
        $days = (int) $date->copy()->startOfDay()->diffInDays($race->race_date->copy()->startOfDay(), false);
        $phase = match(true) {
            $days < 0 => 'post_race',
            $days === 0 => 'race_day',
            $days <= 7 => 'taper',
            $days <= 21 => 'specific',
            default => 'build',
        };
        $check = $state['check_in'] ?? null;
        $safety = $state['health']['safety_screen']['status'] ?? 'incomplete_screen';
        $status = match(true) {
            in_array($safety, ['urgent_assessment', 'clinical_review'], true) => 'symptoms',
            $safety !== 'no_reported_flags' => 'check_in_required',
            ($state['health']['symptoms_reported'] ?? false) => 'symptoms',
            $check === null => 'check_in_required',
            ($check['energy'] ?? 0) <= 2 || ($check['sleep_quality'] ?? 0) <= 2 || ($check['soreness'] ?? 5) >= 4 => 'reduce',
            ($state['readiness_review']['status'] ?? null) === 'medical_review' => 'symptoms',
            ($state['readiness_review']['status'] ?? null) === 'check_in_required' => 'check_in_required',
            ($state['readiness_review']['status'] ?? null) === 'review_recovery' => 'reduce',
            default => 'review_plan',
        };
        return ['days_to_race'=>$days,'phase'=>$phase,'status'=>$status,'automatic_workout'=>null,'safety_status'=>$safety];
    }
}
