<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFoodRequest extends FormRequest
{
    /**
     * Xác định người dùng có được phép thực hiện yêu cầu hay không.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Các quy tắc kiểm tra dữ liệu khi cập nhật thực phẩm.
     */
    public function rules(): array
    {
        // Lấy ID thực phẩm đang được chỉnh sửa.
        $foodId = $this->route('food');

        return [
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('foods', 'name')->ignore($foodId),
            ],

            'category' => [
                'required',
                'string',
                'max:50',
            ],

            'unit' => [
                'required',
                'in:100g,100ml',
            ],

            'calories' => [
                'required',
                'numeric',
                'min:0',
                'max:99999.99',
            ],

            'protein' => [
                'required',
                'numeric',
                'min:0',
                'max:9999.99',
            ],

            'carb' => [
                'required',
                'numeric',
                'min:0',
                'max:9999.99',
            ],

            'fat' => [
                'required',
                'numeric',
                'min:0',
                'max:9999.99',
            ],

            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ];
    }

    /**
     * Thông báo lỗi bằng tiếng Việt.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập tên thực phẩm.',
            'name.max' => 'Tên thực phẩm không được vượt quá 150 ký tự.',
            'name.unique' => 'Tên thực phẩm này đã tồn tại.',

            'category.required' => 'Vui lòng chọn danh mục.',
            'category.max' => 'Danh mục không được vượt quá 50 ký tự.',

            'unit.required' => 'Vui lòng chọn đơn vị tính.',
            'unit.in' => 'Đơn vị tính không hợp lệ.',

            'calories.required' => 'Vui lòng nhập lượng calo.',
            'calories.numeric' => 'Calo phải là số.',
            'calories.min' => 'Calo không được nhỏ hơn 0.',
            'calories.max' => 'Calo vượt quá giới hạn cho phép.',

            'protein.required' => 'Vui lòng nhập lượng Protein.',
            'protein.numeric' => 'Protein phải là số.',
            'protein.min' => 'Protein không được nhỏ hơn 0.',
            'protein.max' => 'Protein vượt quá giới hạn cho phép.',

            'carb.required' => 'Vui lòng nhập lượng Carb.',
            'carb.numeric' => 'Carb phải là số.',
            'carb.min' => 'Carb không được nhỏ hơn 0.',
            'carb.max' => 'Carb vượt quá giới hạn cho phép.',

            'fat.required' => 'Vui lòng nhập lượng Fat.',
            'fat.numeric' => 'Fat phải là số.',
            'fat.min' => 'Fat không được nhỏ hơn 0.',
            'fat.max' => 'Fat vượt quá giới hạn cho phép.',

            'image.image' => 'File tải lên phải là hình ảnh.',
            'image.mimes' => 'Ảnh chỉ được có định dạng JPG, JPEG, PNG hoặc WEBP.',
            'image.max' => 'Dung lượng ảnh không được vượt quá 2MB.',
        ];
    }
}
