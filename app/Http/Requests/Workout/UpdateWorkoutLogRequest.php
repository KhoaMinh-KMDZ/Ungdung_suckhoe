<?php

namespace App\Http\Requests\Workout;

use Illuminate\Support\Facades\Gate;

class UpdateWorkoutLogRequest extends StoreWorkoutLogRequest
{
    public function authorize(): bool
    {
        return Gate::allows('update', $this->route('workoutLog'));
    }
}