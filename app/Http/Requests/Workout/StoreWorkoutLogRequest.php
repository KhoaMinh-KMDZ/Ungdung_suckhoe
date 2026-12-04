<?php

namespace App\Http\Requests\Workout;

use Illuminate\Foundation\Http\FormRequest;

class StoreWorkoutLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'exercise_id' => ['required', 'integer', 'exists:exercises,id'],
            'log_date' => ['required', 'date_format:Y-m-d'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'sets' => ['nullable', 'integer', 'min:1', 'max:4294967295'],
            'reps' => ['nullable', 'integer', 'min:1', 'max:4294967295'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'exercise_id' => 'bài tập',
            'log_date' => 'ngày tập',
            'duration_minutes' => 'số phút tập',
            'sets' => 'số hiệp',
            'reps' => 'số lần mỗi hiệp',
            'note' => 'ghi chú',
        ];
    }
}