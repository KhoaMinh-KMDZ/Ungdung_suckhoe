<?php

namespace Database\Seeders;

use App\Models\Food;
use Illuminate\Database\Seeder;

class FoodSeeder extends Seeder
{
    /**
     * Thêm dữ liệu thực phẩm mẫu vào database.
     */
    public function run(): void
    {
        // Danh sách thực phẩm mẫu.
        // Các chỉ số dinh dưỡng được tính trên 100g hoặc 100ml.
        $foods = [
            // Nhóm tinh bột
            ['Cơm trắng', 'Tinh bột', '100g', 130, 2.7, 28, 0.3],
            ['Cơm gạo lứt', 'Tinh bột', '100g', 111, 2.6, 23, 0.9],
            ['Bún tươi', 'Tinh bột', '100g', 110, 1.7, 25, 0.1],
            ['Bánh phở tươi', 'Tinh bột', '100g', 109, 1.8, 24.5, 0.2],
            ['Khoai lang luộc', 'Tinh bột', '100g', 86, 1.6, 20, 0.1],
            ['Yến mạch', 'Tinh bột', '100g', 389, 16.9, 66.3, 6.9],
            ['Bánh mì trắng', 'Tinh bột', '100g', 265, 9, 49, 3.2],
            ['Khoai tây luộc', 'Tinh bột', '100g', 87, 1.9, 20, 0.1],

            // Nhóm thịt và hải sản
            ['Ức gà luộc', 'Thịt & hải sản', '100g', 165, 31, 0, 3.6],
            ['Đùi gà bỏ da', 'Thịt & hải sản', '100g', 177, 24, 0, 8],
            ['Thịt heo nạc', 'Thịt & hải sản', '100g', 143, 21, 0, 6],
            ['Thịt bò nạc', 'Thịt & hải sản', '100g', 217, 26, 0, 12],
            ['Cá hồi', 'Thịt & hải sản', '100g', 208, 20, 0, 13],
            ['Cá tra', 'Thịt & hải sản', '100g', 90, 16, 0, 2.5],
            ['Tôm', 'Thịt & hải sản', '100g', 99, 24, 0.2, 0.3],
            ['Mực', 'Thịt & hải sản', '100g', 92, 15.6, 3.1, 1.4],

            // Nhóm trứng và sữa
            ['Trứng gà luộc', 'Trứng & sữa', '100g', 155, 13, 1.1, 11],
            ['Sữa tươi không đường', 'Trứng & sữa', '100ml', 61, 3.2, 4.8, 3.3],
            ['Sữa chua không đường', 'Trứng & sữa', '100g', 59, 3.5, 4.7, 3.3],
            ['Phô mai', 'Trứng & sữa', '100g', 403, 25, 1.3, 33],
            ['Sữa đậu nành', 'Trứng & sữa', '100ml', 54, 3.3, 6, 1.8],

            // Nhóm đậu và hạt
            ['Đậu hũ', 'Đậu & hạt', '100g', 76, 8, 1.9, 4.8],
            ['Hạnh nhân', 'Đậu & hạt', '100g', 579, 21, 22, 50],
            ['Đậu phộng', 'Đậu & hạt', '100g', 567, 26, 16, 49],
            ['Bơ đậu phộng', 'Đậu & hạt', '100g', 588, 25, 20, 50],

            // Nhóm trái cây
            ['Chuối', 'Trái cây', '100g', 89, 1.1, 23, 0.3],
            ['Táo', 'Trái cây', '100g', 52, 0.3, 14, 0.2],
            ['Cam', 'Trái cây', '100g', 47, 0.9, 12, 0.1],
            ['Xoài', 'Trái cây', '100g', 60, 0.8, 15, 0.4],
            ['Dưa hấu', 'Trái cây', '100g', 30, 0.6, 7.6, 0.2],
            ['Bơ', 'Trái cây', '100g', 160, 2, 8.5, 14.7],
            ['Thanh long', 'Trái cây', '100g', 60, 1.2, 13, 0],

            // Nhóm rau củ
            ['Bông cải xanh', 'Rau củ', '100g', 34, 2.8, 7, 0.4],
            ['Cà rốt', 'Rau củ', '100g', 41, 0.9, 10, 0.2],
            ['Rau muống luộc', 'Rau củ', '100g', 19, 2.6, 3.1, 0.2],
            ['Cà chua', 'Rau củ', '100g', 18, 0.9, 3.9, 0.2],
            ['Dưa leo', 'Rau củ', '100g', 15, 0.7, 3.6, 0.1],
            ['Cải xanh', 'Rau củ', '100g', 13, 1.5, 2.2, 0.2],

            // Nhóm dầu và chất béo
            ['Dầu ô liu', 'Dầu & chất béo', '100ml', 804.44, 0, 0, 91],

            // Nhóm món ăn Việt
            ['Phở bò', 'Món ăn Việt', '100g', 90, 5.5, 11, 2.5],
            ['Bánh mì thịt', 'Món ăn Việt', '100g', 250, 10, 30, 10],
            ['Cơm tấm sườn', 'Món ăn Việt', '100g', 170, 8, 22, 5],
            ['Gỏi cuốn', 'Món ăn Việt', '100g', 100, 5, 15, 2],
            ['Bún bò Huế', 'Món ăn Việt', '100g', 95, 5.5, 11, 3],

            // Nhóm đồ uống
            ['Cà phê đen không đường', 'Đồ uống', '100ml', 2, 0.3, 0, 0],
            ['Nước cam ép', 'Đồ uống', '100ml', 45, 0.7, 10.4, 0.2],
            ['Trà sữa trân châu', 'Đồ uống', '100ml', 80, 0.8, 16, 1.5],
        ];

        // Duyệt từng thực phẩm và lưu vào database.
        foreach ($foods as [
            $name,
            $category,
            $unit,
            $calories,
            $protein,
            $carb,
            $fat
        ]) {
            // updateOrCreate: có tên thực phẩm rồi thì cập nhật,
            // chưa có thì tạo mới, tránh dữ liệu bị trùng.
            Food::updateOrCreate(
                ['name' => $name],
                [
                    'category' => $category,
                    'unit' => $unit,
                    'calories' => $calories,
                    'protein' => $protein,
                    'carb' => $carb,
                    'fat' => $fat,
                    'is_active' => true,
                ]
            );
        }
    }
}
