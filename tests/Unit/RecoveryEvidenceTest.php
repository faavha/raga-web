<?php

namespace Tests\Unit;

use App\Services\Health\RecoveryEvidence;
use PHPUnit\Framework\TestCase;

class RecoveryEvidenceTest extends TestCase
{
    private function day(int $energy = 4): array
    {
        return ['sleep_quality' => 4, 'energy' => $energy, 'soreness' => 2, 'mood' => 4, 'motivation' => 4];
    }

    public function test_missing_history_is_not_evidence_of_absent_fatigue(): void
    {
        $result = (new RecoveryEvidence)->assess($this->day(), array_fill(0, 6, null), ['status' => 'no_reported_flags']);
        $this->assertNull($result['fatigue']['repeated_concern']);
        $this->assertSame(0, $result['fatigue']['previous_six_days_observed']);
        $this->assertFalse($result['readiness_review']['medical_clearance']);
    }

    public function test_three_reported_concerns_trigger_review_even_with_missing_days(): void
    {
        $result = (new RecoveryEvidence)->assess($this->day(), [$this->day(2), null, $this->day(1), null, $this->day(2), null], ['status' => 'no_reported_flags']);
        $this->assertTrue($result['fatigue']['repeated_concern']);
        $this->assertSame('review_recovery', $result['readiness_review']['status']);
        $this->assertNull($result['readiness_review']['automatic_workout']);
    }

    public function test_safety_overrides_favorable_subjective_data(): void
    {
        $result = (new RecoveryEvidence)->assess($this->day(), array_fill(0, 6, $this->day()), ['status' => 'urgent_assessment']);
        $this->assertSame('medical_review', $result['readiness_review']['status']);
    }

    public function test_incomplete_or_invalid_check_in_is_unknown(): void
    {
        $result = (new RecoveryEvidence)->assess($this->day(0), [], ['status' => 'no_reported_flags']);
        $this->assertSame('unknown', $result['subjective']['status']);
        $this->assertSame('check_in_required', $result['readiness_review']['status']);
    }
}
