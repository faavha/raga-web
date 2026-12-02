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

        return [
            'date' => $day,
            'health' => [
                'status' => 'not_assessed',
                'safety_screen' => (new MedicalSafetyScreen)->assess($checkIn?->safety_answers ?? []),
                'symptoms_reported' => $checkIn === null ? null : filled($checkIn->symptoms),
            ],
            'fitness' => ['status' => 'not_assessed'],
            'fatigue' => [
                'status' => 'not_assessed',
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
