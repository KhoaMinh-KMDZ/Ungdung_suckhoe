<?php

namespace Database\Factories;

use App\Models\Food;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Food>
 */
class FoodFactory extends Factory
{
    /**
     * Định nghĩa dữ liệu thực phẩm giả để phục vụ kiểm thử.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Sinh tên thực phẩm ngẫu nhiên, không trùng nhau.
        $name = $this->faker->unique()->words(3, true);

        // Các nhóm thực phẩm đang sử dụng trong dự án.
        $categories = [
            'Tinh bột',
            'Thịt & hải sản',
            'Trứng & sữa',
            'Đậu & hạt',
            'Trái cây',
            'Rau củ',
            'Dầu & chất béo',
            'Món ăn Việt',
            'Đồ uống',
        ];

        return [
            // Tên thực phẩm
            'name' => Str::title($name),

            // Nhóm thực phẩm
            'category' => $this->faker->randomElement($categories),

            // Đơn vị tính
            'unit' => $this->faker->randomElement([
                '100g',
                '100ml',
            ]),

            // Các chỉ số dinh dưỡng không âm
            'calories' => $this->faker->randomFloat(2, 0, 900),
            'protein' => $this->faker->randomFloat(2, 0, 100),
            'carb' => $this->faker->randomFloat(2, 0, 100),
            'fat' => $this->faker->randomFloat(2, 0, 100),

            // Ảnh mặc định để trống
            'image' => null,

            // Thực phẩm đang hoạt động
            'is_active' => true,
        ];
    }
}
