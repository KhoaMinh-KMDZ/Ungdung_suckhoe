<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateWaterLogRequest extends FormRequest
{
    /**
     * Cho phép người dùng đã đăng nhập gửi yêu cầu cập nhật.
     * Quyền sở hữu nhật ký sẽ được kiểm tra trong Controller.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Các quy tắc kiểm tra dữ liệu cập nhật.
     */
    public function rules(): array
    {
        return [
            // Ngày ghi nhận phải hợp lệ và không nằm trong tương lai.
            'log_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:1000-01-01',
                'before_or_equal:today',
            ],

            // Lượng nước phải là số nguyên dương.
            'amount_ml' => [
                'required',
                'integer',
                'min:1',
                'max:4294967295',
            ],
        ];
    }

    /**
     * Thông báo lỗi bằng tiếng Việt.
     */
    public function messages(): array
    {
        return [
            'log_date.required' => 'Vui lòng chọn ngày ghi nhận.',
            'log_date.date_format' => 'Ngày ghi nhận không hợp lệ.',
            'log_date.after_or_equal' => 'Ngày ghi nhận phải từ 01/01/1000 trở đi.',
            'log_date.before_or_equal' => 'Ngày ghi nhận không được nằm trong tương lai.',

            'amount_ml.required' => 'Vui lòng nhập lượng nước đã uống.',
            'amount_ml.integer' => 'Lượng nước phải là số nguyên.',
            'amount_ml.min' => 'Lượng nước phải lớn hơn 0 ml.',
            'amount_ml.max' => 'Lượng nước vượt quá giới hạn cho phép.',
        ];
    }
}
