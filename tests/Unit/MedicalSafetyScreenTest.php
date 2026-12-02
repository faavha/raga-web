<?php

namespace Tests\Unit;

use App\Services\Health\MedicalSafetyScreen;
use PHPUnit\Framework\TestCase;

class MedicalSafetyScreenTest extends TestCase
{
    public function test_urgent_symptom_takes_priority_over_other_flags(): void
    {
        $result = (new MedicalSafetyScreen)->assess(['fever' => true, 'chest_pain_now' => true]);
        $this->assertSame('urgent_assessment', $result['status']);
        $this->assertFalse($result['automatic_training_allowed']);
        $this->assertFalse($result['medical_clearance']);
    }

    public function test_review_flag_blocks_automatic_training(): void
    {
        $result = (new MedicalSafetyScreen)->assess(['fever' => true]);
        $this->assertSame('clinical_review', $result['status']);
        $this->assertFalse($result['automatic_training_allowed']);
    }

    public function test_missing_or_non_boolean_answers_are_not_negative_answers(): void
    {
        foreach ([[], ['fever' => 0], ['fever' => 'false']] as $answers) {
            $result = (new MedicalSafetyScreen)->assess($answers);
            $this->assertSame('incomplete_screen', $result['status']);
            $this->assertFalse($result['automatic_training_allowed']);
        }
    }

    public function test_negative_screen_does_not_grant_medical_clearance(): void
    {
        $answers = array_fill_keys(['chest_pain_now', 'severe_breathlessness_now', 'fainting_during_exercise', 'new_neurological_symptoms', 'fever', 'acute_illness', 'new_exertional_chest_pain', 'unexplained_dizziness', 'injury_limiting_movement'], false);
        $result = (new MedicalSafetyScreen)->assess($answers);
        $this->assertSame('no_reported_flags', $result['status']);
        $this->assertFalse($result['medical_clearance']);
        $this->assertFalse($result['automatic_training_allowed']);
    }
}
