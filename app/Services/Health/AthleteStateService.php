<?php

namespace App\Services\Health;

use App\Models\ReadinessScore;
use App\Models\RecoveryScore;
use App\Models\User;
use Illuminate\Support\Carbon;

class AthleteStateService
{
    public function __construct(private DailyCheckInService $checkIns) {}

    public function forDate(User $user, Carbon $date): array
    {
        $day = $date->toDateString();
        $checkIn = $this->checkIns->forDate($user, $date);
        $recovery = RecoveryScore::query()->where('user_id', $user->id)->whereDate('date', $day)->first();
        $readiness = ReadinessScore::query()->where('user_id', $user->id)->whereDate('date', $day)->first();

        $fields = ['sleep_quality', 'energy', 'soreness', 'mood', 'motivation'];
        $history = [];
        for ($i = 1; $i <= 6; $i++) {
            $history[] = $this->checkIns->forDate($user, $date->copy()->subDays($i))?->only($fields);
        }
        $safety = (new MedicalSafetyScreen)->assess($checkIn?->safety_answers ?? []);
        $evidence = (new RecoveryEvidence)->assess($checkIn?->only($fields), $history, $safety, filled($checkIn?->symptoms));

        return [
            'subjective' => $evidence['subjective'],
            'readiness_review' => $evidence['readiness_review'],
            'rule_version' => $evidence['rule_version'],
            'date' => $day,
            'health' => [
                'status' => 'not_assessed',
                'safety_screen' => $safety,
                'symptoms_reported' => $checkIn === null ? null : filled($checkIn->symptoms),
            ],
            'fitness' => ['status' => 'not_assessed'],
            'fatigue' => $evidence['fatigue'] + [
                'energy' => $checkIn?->energy,
                'soreness' => $checkIn?->soreness,
            ],
            'readiness' => [
                'status' => 'experimental',
                'recovery' => $this->scoreEvidence($recovery),
                'readiness' => $this->scoreEvidence($readiness),
            ],
            'check_in' => $checkIn?->only(['sleep_quality', 'energy', 'soreness', 'mood', 'motivation']),
            'recommendation' => null,
        ];
    }

    private function scoreEvidence(RecoveryScore|ReadinessScore|null $record): array
    {
        if ($record === null || $record->data_coverage === null) {
            return ['status' => 'unknown', 'coverage' => null, 'score' => null];
        }

        return [
            'status' => $record->coverage_status,
            'coverage' => $record->data_coverage,
            'score' => $record->interpretable_score,
        ];
    }
}
