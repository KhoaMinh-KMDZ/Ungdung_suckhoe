<?php

namespace App\Http\Requests\Workout;

use Illuminate\Validation\Rule;

class UpdateExerciseRequest extends StoreExerciseRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['name'] = ['required', 'string', 'max:150', 
        Rule::unique('exercises', 'name')->ignore($this->route('exercise'))];
        $rules['is_active'] = ['required', 'boolean'];

        return $rules;
    }
}