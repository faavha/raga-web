<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'date', 'sleep_quality', 'energy', 'soreness', 'mood', 'motivation', 'symptoms', 'safety_answers'])]
class DailyCheckIn extends Model
{
    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'safety_answers' => 'array',
            'sleep_quality' => 'integer',
            'energy' => 'integer',
            'soreness' => 'integer',
            'mood' => 'integer',
            'motivation' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
