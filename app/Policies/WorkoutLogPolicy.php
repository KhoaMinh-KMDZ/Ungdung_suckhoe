<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WorkoutLog;

class WorkoutLogPolicy
{
    public function view(User $user, WorkoutLog $workoutLog): bool
    {
        return $user->id !== null && (string) $user->id === (string) $workoutLog->user_id;
    }

    public function update(User $user, WorkoutLog $workoutLog): bool
    {
        return $this->view($user, $workoutLog);
    }

    public function delete(User $user, WorkoutLog $workoutLog): bool
    {
        return $this->view($user, $workoutLog);
    }
}