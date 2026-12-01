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

    public function attributes(): array
    {
        return [
            'from' => __('khoa_health.weights.filter.attributes.from', [], 'vi'),
            'to' => __('khoa_health.weights.filter.attributes.to', [], 'vi'),
        ];
    }

    public function messages(): array
    {
        return [
            'from.date_format' => __('khoa_health.weights.filter.from_invalid', [], 'vi'),
            'to.date_format' => __('khoa_health.weights.filter.to_invalid', [], 'vi'),
            'to.after_or_equal' => __('khoa_health.weights.filter.reversed_range', [], 'vi'),
        ];
    }
}
