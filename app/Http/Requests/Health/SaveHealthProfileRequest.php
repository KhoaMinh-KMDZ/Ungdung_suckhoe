<?php

namespace App\Http\Requests\Health;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveHealthProfileRequest extends FormRequest
{
    public function rules(): array
    {
        $today = CarbonImmutable::today();
        $youngest = $today->subYearsNoOverflow(13)->toDateString();
        $oldest = $today->subYearsNoOverflow(101)->addDay()->toDateString();

        return [
            'height_cm' => ['bail', 'required', 'numeric', 'decimal:0,1', 'between:100,250'],
            'current_weight_kg' => [
                Rule::excludeIf($this->user()->weightLogs()->exists()),
                'bail', 'required', 'numeric', 'decimal:0,1', 'between:20,300',
            ],
            'target_weight_kg' => ['bail', 'required', 'numeric', 'decimal:0,1', 'between:20,300'],
            'birth_date' => ['bail', 'required', 'date_format:Y-m-d', "after_or_equal:{$oldest}", "before_or_equal:{$youngest}"],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'activity_level' => ['required', Rule::in(['sedentary', 'light', 'moderate', 'active', 'very_active'])],
            'goal' => ['required', Rule::in(['lose', 'maintain', 'gain'])],
            'water_goal_ml' => ['bail', 'required', 'integer', 'between:500,10000'],
            'avatar' => ['bail', 'nullable', 'file', 'image', 'mimes:jpg,png,webp', 'max:2048'],
        ];
    }

    public function attributes(): array
    {
        return [
            'height_cm' => __('khoa_health.profile.attributes.height_cm', [], 'vi'),
            'current_weight_kg' => __('khoa_health.profile.attributes.current_weight_kg', [], 'vi'),
            'target_weight_kg' => __('khoa_health.profile.attributes.target_weight_kg', [], 'vi'),
            'birth_date' => __('khoa_health.profile.attributes.birth_date', [], 'vi'),
            'gender' => __('khoa_health.profile.attributes.gender', [], 'vi'),
            'activity_level' => __('khoa_health.profile.attributes.activity_level', [], 'vi'),
            'goal' => __('khoa_health.profile.attributes.goal', [], 'vi'),
            'water_goal_ml' => __('khoa_health.profile.attributes.water_goal_ml', [], 'vi'),
            'avatar' => __('khoa_health.profile.attributes.avatar', [], 'vi'),
        ];
    }

    public function messages(): array
    {
        return [
            'required' => __('khoa_health.profile.validation.required', [], 'vi'),
            'numeric' => __('khoa_health.profile.validation.numeric', [], 'vi'),
            'decimal' => __('khoa_health.profile.validation.decimal', [], 'vi'),
            'between' => ['numeric' => __('khoa_health.profile.validation.numeric_range', [], 'vi')],
            'date_format' => __('khoa_health.profile.validation.birth_date_format', [], 'vi'),
            'birth_date.after_or_equal' => __('khoa_health.profile.validation.age_range', [], 'vi'),
            'birth_date.before_or_equal' => __('khoa_health.profile.validation.age_range', [], 'vi'),
            'in' => __('khoa_health.profile.validation.invalid_choice', [], 'vi'),
            'integer' => __('khoa_health.profile.validation.integer', [], 'vi'),
            'avatar.file' => __('khoa_health.profile.validation.avatar_file', [], 'vi'),
            'avatar.image' => __('khoa_health.profile.validation.avatar_image', [], 'vi'),
            'avatar.mimes' => __('khoa_health.profile.validation.avatar_type', [], 'vi'),
            'avatar.uploaded' => __('khoa_health.profile.validation.avatar_upload_failed', [], 'vi'),
            'avatar.max' => __('khoa_health.profile.validation.avatar_size', [], 'vi'),
        ];
    }
}
