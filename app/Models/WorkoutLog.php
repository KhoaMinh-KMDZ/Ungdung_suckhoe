<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkoutLog extends Model
{
    protected $fillable = [
        'exercise_id',
        'log_date',
        'duration_minutes',
        'sets',
        'reps',
        'calories_burned',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'log_date' => 'date',
            'calories_burned' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class, 'exercise_id');
    }
}