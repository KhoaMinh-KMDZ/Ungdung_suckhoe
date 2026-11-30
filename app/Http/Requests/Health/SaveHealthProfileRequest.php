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
            'height_cm' => 'chiều cao',
            'current_weight_kg' => 'cân nặng hiện tại',
            'target_weight_kg' => 'cân nặng mục tiêu',
            'birth_date' => 'ngày sinh',
            'gender' => 'giới tính',
            'activity_level' => 'mức độ vận động',
            'goal' => 'mục tiêu',
            'water_goal_ml' => 'lượng nước mục tiêu',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Vui lòng nhập hoặc chọn :attribute.',
            'numeric' => ':Attribute phải là số.',
            'decimal' => ':Attribute chỉ được có tối đa 1 chữ số thập phân.',
            'between.numeric' => ':Attribute phải nằm trong khoảng từ :min đến :max.',
            'date_format' => 'Ngày sinh không hợp lệ.',
            'birth_date.after_or_equal' => 'Tuổi phải từ 13 đến 100.',
            'birth_date.before_or_equal' => 'Tuổi phải từ 13 đến 100.',
            'in' => ':Attribute không hợp lệ.',
            'integer' => ':Attribute phải là số nguyên.',
            'avatar.file' => 'Vui lòng chọn một tệp ảnh.',
            'avatar.image' => 'Vui lòng chọn tệp ảnh JPG, PNG hoặc WebP.',
            'avatar.mimes' => 'Ảnh đại diện phải có định dạng JPG, PNG hoặc WebP.',
            'avatar.max' => 'Ảnh đại diện tối đa 2 MB.',
        ];
    }
}
