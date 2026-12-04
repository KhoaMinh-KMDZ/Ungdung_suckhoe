<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkoutPlan extends Model
{
    protected $fillable = [
        'name',
        'description',
        'level',
        'duration_weeks',
        'cover_image',
        'is_premium',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_premium' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function coach(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coach_id');
    }

    public function days(): HasMany
    {
        return $this->hasMany(WorkoutPlanDay::class, 'workout_plan_id')->orderBy('day_number');
    }

    public function items(): HasMany
    {
        return $this->hasMany(WorkoutPlanItem::class, 'workout_plan_id')->orderBy('day_number')->orderBy('sort_order');
    }

    
}