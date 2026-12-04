<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMealLogRequest extends FormRequest
{
    /**
     * Cho phép gửi yêu cầu chỉnh sửa.
     * Quyền sở hữu nhật ký sẽ được kiểm tra bằng MealLogPolicy.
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
            // Controller kiểm tra trạng thái khi người dùng thay món hoặc khẩu phần.
            'food_id' => [
                'required',
                'integer',
                Rule::exists('foods', 'id'),
            ],

            // Ngày ghi nhận không được nằm trong tương lai.
            'log_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:1000-01-01',
                'before_or_equal:today',
            ],

            // Chỉ chấp nhận bốn loại bữa ăn.
            'meal_type' => [
                'required',
                Rule::in(['breakfast', 'lunch', 'dinner', 'snack']),
            ],

            // Khẩu phần phải lớn hơn 0 và phù hợp kiểu DECIMAL(7,1).
            'quantity_g' => [
                'required',
                'numeric',
                'decimal:0,1',
                'min:0.1',
                'max:999999.9',
            ],
        ];
    }

    /**
     * Thông báo lỗi bằng tiếng Việt.
     */
    public function messages(): array
    {
        return [
            'food_id.required' => 'Vui lòng chọn thực phẩm.',
            'food_id.integer' => 'Thực phẩm được chọn không hợp lệ.',
            'food_id.exists' => 'Thực phẩm không tồn tại hoặc đã ngừng sử dụng.',

            'log_date.required' => 'Vui lòng chọn ngày ghi nhận.',
            'log_date.date_format' => 'Ngày ghi nhận không hợp lệ.',
            'log_date.after_or_equal' => 'Ngày ghi nhận phải từ 01/01/1000 trở đi.',
            'log_date.before_or_equal' => 'Ngày ghi nhận không được nằm trong tương lai.',

            'meal_type.required' => 'Vui lòng chọn loại bữa ăn.',
            'meal_type.in' => 'Loại bữa ăn không hợp lệ.',

            'quantity_g.required' => 'Vui lòng nhập khẩu phần.',
            'quantity_g.numeric' => 'Khẩu phần phải là một số.',
            'quantity_g.decimal' => 'Khẩu phần chỉ được có tối đa 1 chữ số thập phân.',
            'quantity_g.min' => 'Khẩu phần phải lớn hơn 0.',
            'quantity_g.max' => 'Khẩu phần vượt quá giới hạn cho phép.',
        ];
    }
}
