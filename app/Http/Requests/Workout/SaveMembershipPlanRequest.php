<?php

namespace App\Http\Requests\Workout;

use App\Models\MembershipPlan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveMembershipPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $uniqueName = Rule::unique('membership_plans', 'name');
        $plan = $this->route('membershipPlan');

        if ($plan instanceof MembershipPlan) {
            $uniqueName->ignore($plan);
        }

        $minDays = $this->integer('price') > 0 ? 1 : 0;
        $maxDays = 1 + (int) today()->diffInDays('9999-12-31');

        return [
            'name' => ['required', 'string', 'max:100', $uniqueName],
            'price' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'duration_days' => ['required', 'integer', 'min:' . $minDays, 'max:' . $maxDays],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'tên gói',
            'price' => 'giá gói',
            'duration_days' => 'số ngày hiệu lực',
            'description' => 'mô tả',
            'is_active' => 'trạng thái',
        ];
    }
}