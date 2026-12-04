<?php

namespace App\Services;

use App\Models\Food;
use App\Models\User;
use InvalidArgumentException;

class NutritionService
{
    /**
     * Tính giá trị dinh dưỡng theo khẩu phần thực phẩm.
     *
     * Giá trị dinh dưỡng của Food được tính trên 100g hoặc 100ml.
     */
    public function calculate(Food $food, float $quantity): array
    {
        // Kiểm tra khối lượng thực phẩm phải lớn hơn 0.
        if ($quantity <= 0) {
            throw new InvalidArgumentException(
                'Khẩu phần thực phẩm phải lớn hơn 0.'
            );
        }

        // Tính tỷ lệ khẩu phần so với 100g hoặc 100ml.
        $ratio = $quantity / 100;

        // Trả về dữ liệu dinh dưỡng tại thời điểm ghi nhận.
        return [
            'food_id' => $food->id,
            'quantity_g' => round($quantity, 1),
            'unit_at_log' => $food->unit,

            'calories' => round((float) $food->calories * $ratio, 2),
            'protein' => round((float) $food->protein * $ratio, 2),
            'carb' => round((float) $food->carb * $ratio, 2),
            'fat' => round((float) $food->fat * $ratio, 2),
        ];
    }

    /**
     * Tổng hợp dinh dưỡng theo từng bữa và cả ngày.
     */
    public function summarizeDay(User $user, string $date): array
    {
        // Chỉ lấy nhật ký của người dùng đang được truyền vào.
        $rows = $user->mealLogs()
            ->whereDate('log_date', $date)
            ->selectRaw('
            meal_type,
            COUNT(*) AS items_count,
            COALESCE(SUM(calories), 0) AS calories,
            COALESCE(SUM(protein), 0) AS protein,
            COALESCE(SUM(carb), 0) AS carb,
            COALESCE(SUM(fat), 0) AS fat
        ')
            ->groupBy('meal_type')
            ->get()
            ->keyBy('meal_type');

        // Các loại bữa ăn trong hệ thống.
        $mealTypes = [
            'breakfast' => 'Bữa sáng',
            'lunch' => 'Bữa trưa',
            'dinner' => 'Bữa tối',
            'snack' => 'Bữa phụ',
        ];

        $meals = [];

        $dailyTotals = [
            'items_count' => 0,
            'calories' => 0,
            'protein' => 0,
            'carb' => 0,
            'fat' => 0,
        ];

        // Tổng hợp từng bữa ăn.
        foreach ($mealTypes as $type => $label) {
            $row = $rows->get($type);

            $summary = [
                'label' => $label,
                'items_count' => (int) ($row->items_count ?? 0),
                'calories' => round((float) ($row->calories ?? 0), 2),
                'protein' => round((float) ($row->protein ?? 0), 2),
                'carb' => round((float) ($row->carb ?? 0), 2),
                'fat' => round((float) ($row->fat ?? 0), 2),
            ];

            $meals[$type] = $summary;

            // Cộng vào tổng dinh dưỡng cả ngày.
            foreach ($dailyTotals as $key => $value) {
                $dailyTotals[$key] += $summary[$key];
            }
        }

        // Làm tròn các chỉ số dinh dưỡng.
        foreach (['calories', 'protein', 'carb', 'fat'] as $key) {
            $dailyTotals[$key] = round($dailyTotals[$key], 2);
        }

        return [
            'date' => $date,
            'meals' => $meals,
            'daily_totals' => $dailyTotals,
        ];
    }
}
