<?php

return [
    'profile' => [
        'saved' => 'Đã lưu hồ sơ sức khỏe.',
        'attributes' => [
            'height_cm' => 'chiều cao',
            'current_weight_kg' => 'cân nặng hiện tại',
            'target_weight_kg' => 'cân nặng mục tiêu',
            'birth_date' => 'ngày sinh',
            'gender' => 'giới tính',
            'activity_level' => 'mức độ vận động',
            'goal' => 'mục tiêu',
            'water_goal_ml' => 'lượng nước mục tiêu',
        ],
        'validation' => [
            'required' => 'Vui lòng nhập hoặc chọn :attribute.',
            'numeric' => ':Attribute phải là số.',
            'decimal' => ':Attribute chỉ được có tối đa 1 chữ số thập phân.',
            'birth_date_format' => 'Ngày sinh không hợp lệ.',
            'age_range' => 'Tuổi phải từ 13 đến 100.',
            'invalid_choice' => ':Attribute không hợp lệ.',
            'integer' => ':Attribute phải là số nguyên.',
            'avatar_file' => 'Vui lòng chọn một tệp ảnh.',
            'avatar_image' => 'Vui lòng chọn tệp ảnh JPG, PNG hoặc WebP.',
            'avatar_type' => 'Ảnh đại diện phải có định dạng JPG, PNG hoặc WebP.',
            'avatar_size' => 'Ảnh đại diện tối đa 2 MB.',
        ],
        'avatar_storage_failed' => 'Không thể lưu ảnh đại diện.',
        'current_weight_required' => 'Vui lòng nhập cân nặng hiện tại.',
    ],
    'weights' => [
        'saved' => 'Đã lưu cân nặng.',
        'deleted' => 'Đã xóa bản ghi cân nặng.',
        'validation' => [
            'date_required' => 'Vui lòng chọn ngày đo.',
            'date_invalid' => 'Ngày đo không hợp lệ.',
            'date_too_early' => 'Ngày đo phải từ ngày 01/01/1900.',
            'date_in_future' => 'Ngày đo không được ở tương lai.',
            'weight_required' => 'Vui lòng nhập cân nặng.',
            'weight_numeric' => 'Cân nặng phải là số.',
            'weight_decimal' => 'Cân nặng chỉ được có tối đa 1 chữ số thập phân.',
            'weight_range' => 'Cân nặng phải từ 20 đến 300 kg.',
            'note_string' => 'Ghi chú phải là văn bản.',
            'note_max' => 'Ghi chú chỉ được dài tối đa 255 ký tự.',
        ],
        'filter' => [
            'from_invalid' => 'Ngày bắt đầu không hợp lệ.',
            'to_invalid' => 'Ngày kết thúc không hợp lệ.',
            'reversed_range' => 'Ngày kết thúc phải từ ngày bắt đầu trở đi.',
        ],
    ],
    'bmi' => [
        'underweight' => 'Thiếu cân',
        'normal' => 'Bình thường',
        'overweight' => 'Thừa cân',
        'obese' => 'Béo phì',
    ],
];
