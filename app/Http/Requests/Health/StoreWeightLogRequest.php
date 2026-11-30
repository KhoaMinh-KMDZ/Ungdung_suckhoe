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

    public function messages(): array
    {
        return [
            'log_date.required' => 'Vui lòng chọn ngày đo.',
            'log_date.date_format' => 'Ngày đo không hợp lệ.',
            'log_date.after_or_equal' => 'Ngày đo phải từ ngày 01/01/1900.',
            'log_date.before_or_equal' => 'Ngày đo không được ở tương lai.',
            'weight_kg.required' => 'Vui lòng nhập cân nặng.',
            'weight_kg.numeric' => 'Cân nặng phải là số.',
            'weight_kg.decimal' => 'Cân nặng chỉ được có tối đa 1 chữ số thập phân.',
            'weight_kg.between' => 'Cân nặng phải từ 20 đến 300 kg.',
            'note.string' => 'Ghi chú phải là văn bản.',
            'note.max' => 'Ghi chú chỉ được dài tối đa 255 ký tự.',
        ];
    }
}
