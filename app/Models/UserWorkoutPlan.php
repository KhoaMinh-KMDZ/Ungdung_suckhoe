<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserWorkoutPlan extends Model
{
    protected $fillable = ['workout_plan_id', 'started_at', 'status'];

    protected function casts(): array
    {
        return ['started_at' => 'date'];
    }

    public function completions(): HasMany
    {
        return $this->hasMany(UserPlanDayCompletion::class, 'user_workout_plan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
