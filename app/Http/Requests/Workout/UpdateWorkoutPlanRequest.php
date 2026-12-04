<?php

namespace App\Http\Requests\Workout;

use Illuminate\Support\Facades\Gate;

class UpdateWorkoutPlanRequest extends StoreWorkoutPlanRequest
{
    public function authorize(): bool
    {
        return Gate::allows('update', $this->route('workoutPlan'));
    }

    public function rules(): array
    {
        $rules = parent::rules();
        $rules['days'] = ['sometimes', 'required', 'array', 'min:1', 'max:255'];

        return $rules;
    }
}