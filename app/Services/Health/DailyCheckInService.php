<?php

namespace App\Services\Health;

use App\Models\DailyCheckIn;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

class DailyCheckInService
{
    public function save(User $user, array $input): DailyCheckIn
    {
        $data = Validator::make($input, [
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'sleep_quality' => ['required', 'integer', 'between:1,5'],
            'energy' => ['required', 'integer', 'between:1,5'],
            'soreness' => ['required', 'integer', 'between:1,5'],
            'mood' => ['required', 'integer', 'between:1,5'],
            'motivation' => ['required', 'integer', 'between:1,5'],
            'symptoms' => ['nullable', 'string', 'max:1000'],
            'safety_answers' => ['sometimes', 'array:chest_pain_now,severe_breathlessness_now,fainting_during_exercise,new_neurological_symptoms,fever,acute_illness,new_exertional_chest_pain,unexplained_dizziness,injury_limiting_movement'],
            'safety_answers.*' => ['required', 'boolean'],
        ])->validate();

        $date = $data['date'];
        $attributes = array_diff_key($data, ['date' => true]);
        $attributes['symptoms'] = $data['symptoms'] ?? null;
        if (isset($data['safety_answers'])) {
            $attributes['safety_answers'] = json_encode(array_map(fn ($value) => (bool) $value, $data['safety_answers']), JSON_THROW_ON_ERROR);
        }
        DailyCheckIn::query()->upsert(
            [array_merge($attributes, ['user_id' => $user->id, 'date' => $date])],
            ['user_id', 'date'],
            array_keys($attributes)
        );

        return DailyCheckIn::query()->where('user_id', $user->id)
            ->whereDate('date', $date)->firstOrFail();
    }

    public function forDate(User $user, Carbon $date): ?DailyCheckIn
    {
        return DailyCheckIn::query()->where('user_id', $user->id)
            ->whereDate('date', $date->toDateString())->first();
    }
}
