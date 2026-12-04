<?php

namespace App\Http\Requests\Workout;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMuscleGroupRequest extends StoreMuscleGroupRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['name'] = ['required', 'string', 'max:100', Rule::unique('muscle_groups', 'name')->ignore($this->route('muscleGroup'))];
        $rules['is_active'] = ['required', 'boolean'];

        return $rules;
    }
}
