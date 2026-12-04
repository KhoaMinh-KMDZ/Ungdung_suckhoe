<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WorkoutPlan;

class WorkoutPlanPolicy
{
    public function update(User $user, WorkoutPlan $workoutPlan): bool
    {
        return $user->id !== null && $user->role === User::ROLE_COACH && (string) $user->id === (string) $workoutPlan->coach_id;
    }
}