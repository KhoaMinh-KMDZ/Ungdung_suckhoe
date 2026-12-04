<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Exercise extends Model
{
    public const DIFFICULTIES = [
        'beginner' => 'Cơ bản',
        'intermediate' => 'Trung cấp',
        'advanced' => 'Nâng cao',
    ];
    protected $fillable = [
        'muscle_group_id',
        'name',
        'difficulty',
        'equipment',
        'calories_per_min',
        'video_url',
        'instructions',
        'image',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['calories_per_min' => 'decimal:2', 'is_active' => 'boolean',];
    }

    public function muscleGroup(): BelongsTo
    {
        return $this->belongsTo(MuscleGroup::class, 'muscle_group_id');
    }

    public function workoutLogs(): HasMany
    {
        return $this->hasMany(WorkoutLog::class, 'exercise_id');
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('exercises.is_active', true)->whereHas('muscleGroup', fn($group) => $group->where('is_active', true));
    }
}
