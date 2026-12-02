<?php

namespace App\Services\Health;

class MedicalSafetyScreen
{
    /**
     * Explicit self-reported symptoms only. Missing answers are not negatives.
     * This is a safety gate, not a diagnosis or medical clearance.
     */
    public function assess(array $answers): array
    {
        $urgent = ['chest_pain_now', 'severe_breathlessness_now', 'fainting_during_exercise', 'new_neurological_symptoms'];
        $review = ['fever', 'acute_illness', 'new_exertional_chest_pain', 'unexplained_dizziness', 'injury_limiting_movement'];
        foreach ($urgent as $key) {
            if (($answers[$key] ?? null) === true) {
                return ['status' => 'urgent_assessment', 'automatic_training_allowed' => false, 'medical_clearance' => false];
            }
        }
        foreach ($review as $key) {
            if (($answers[$key] ?? null) === true) {
                return ['status' => 'clinical_review', 'automatic_training_allowed' => false, 'medical_clearance' => false];
            }
        }
        foreach (array_merge($urgent, $review) as $key) {
            if (($answers[$key] ?? null) !== false) {
                return ['status' => 'incomplete_screen', 'automatic_training_allowed' => false, 'medical_clearance' => false];
            }
        }
        return ['status' => 'no_reported_flags', 'automatic_training_allowed' => false, 'medical_clearance' => false];
    }
}
