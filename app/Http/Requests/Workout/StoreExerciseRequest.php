<?php

namespace App\Http\Requests\Workout;

use Illuminate\Validation\Rule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use App\Models\Exercise;


class StoreExerciseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150', 'unique:exercises,name'],
            'muscle_group_id' => ['required', 'integer', 'exists:muscle_groups,id'],
            'difficulty' => ['required', Rule::in(array_keys(Exercise::DIFFICULTIES))],
            'equipment' => ['nullable', 'string', 'max:100'],
            'calories_per_min' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:999.99'],
            'video_url' => ['nullable', 'url:http,https', 'max:255'],
            'instructions' => ['nullable', 'string', 'max:10000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'Tên bài tập',
            'muscle_group_id' => 'Nhóm cơ',
            'difficulty' => 'Mức độ khó',
            'equipment' => 'Thiết bị',
            'calories_per_min' => 'Lượng calo tiêu thụ mỗi phút',
            'video_url' => 'URL video hướng dẫn',
            'instructions' => 'Hướng dẫn thực hiện',
            'image' => 'Hình ảnh bài tập',
        ];
    }
}
