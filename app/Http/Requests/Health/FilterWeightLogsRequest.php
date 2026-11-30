<?php

namespace App\Http\Requests\Health;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterWeightLogsRequest extends FormRequest
{
    protected $redirectRoute = 'health.weights.index';

    public function rules(): array
    {
        return [
            'from' => ['bail', 'nullable', 'date_format:Y-m-d'],
            'to' => [
                'bail', 'nullable', 'date_format:Y-m-d',
                Rule::when(is_string($this->input('from')) && $this->filled('from'), ['after_or_equal:from']),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'from.date_format' => 'Ngày bắt đầu không hợp lệ.',
            'to.date_format' => 'Ngày kết thúc không hợp lệ.',
            'to.after_or_equal' => 'Ngày kết thúc phải từ ngày bắt đầu trở đi.',
        ];
    }
}
