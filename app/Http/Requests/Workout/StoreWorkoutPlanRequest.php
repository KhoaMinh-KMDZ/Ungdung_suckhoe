<?php

namespace App\Http\Requests\Workout;

use App\Models\Exercise;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorkoutPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:10000'],
            'level' => ['required', Rule::in(array_keys(Exercise::DIFFICULTIES))],
            'duration_weeks' => ['required', 'integer', 'min:1', 'max:255'],
            'is_premium' => ['sometimes', 'required', 'boolean'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'days' => ['required', 'array', 'min:1', 'max:255'],
            'days.*.items' => ['required', 'array', 'min:1', 'max:255'],
            'days.*.items.*.exercise_id' => ['required', 'integer', 'min:1'],
            'days.*.items.*.sets' => ['nullable', 'integer', 'min:1', 'max:4294967295'],
            'days.*.items.*.reps' => ['nullable', 'integer', 'min:1', 'max:4294967295'],
            'days.*.items.*.duration_minutes' => ['nullable', 'integer', 'min:1', 'max:4294967295'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'tên giáo án',
            'description' => 'mô tả',
            'level' => 'trình độ',
            'duration_weeks' => 'số tuần',
            'cover_image' => 'ảnh bìa',
            'days' => 'danh sách buổi tập',
            'days.*.items' => 'danh sách bài trong buổi',
            'days.*.items.*.exercise_id' => 'bài tập',
            'days.*.items.*.sets' => 'số hiệp',
            'days.*.items.*.reps' => 'số lần',
            'days.*.items.*.duration_minutes' => 'số phút',
        ];
    }
}