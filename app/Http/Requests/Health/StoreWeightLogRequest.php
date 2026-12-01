<?php

namespace App\Http\Requests\Health;

use Illuminate\Foundation\Http\FormRequest;

class StoreWeightLogRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'log_date' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:today'],
            'weight_kg' => ['bail', 'required', 'numeric', 'decimal:0,1', 'between:20,300'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'log_date' => __('khoa_health.weights.attributes.log_date', [], 'vi'),
            'weight_kg' => __('khoa_health.weights.attributes.weight_kg', [], 'vi'),
            'note' => __('khoa_health.weights.attributes.note', [], 'vi'),
        ];
    }

    public function messages(): array
    {
        return [
            'log_date.required' => __('khoa_health.weights.validation.date_required', [], 'vi'),
            'log_date.date_format' => __('khoa_health.weights.validation.date_invalid', [], 'vi'),
            'log_date.after_or_equal' => __('khoa_health.weights.validation.date_too_early', [], 'vi'),
            'log_date.before_or_equal' => __('khoa_health.weights.validation.date_in_future', [], 'vi'),
            'weight_kg.required' => __('khoa_health.weights.validation.weight_required', [], 'vi'),
            'weight_kg.numeric' => __('khoa_health.weights.validation.weight_numeric', [], 'vi'),
            'weight_kg.decimal' => __('khoa_health.weights.validation.weight_decimal', [], 'vi'),
            'weight_kg.between' => __('khoa_health.weights.validation.weight_range', [], 'vi'),
            'note.string' => __('khoa_health.weights.validation.note_string', [], 'vi'),
            'note.max' => __('khoa_health.weights.validation.note_max', [], 'vi'),
        ];
    }
}
