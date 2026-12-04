<?php

namespace Tests\Unit;

use App\Models\Food;
use App\Services\NutritionService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class NutritionServiceTest extends TestCase
{
    /**
     * Kiểm tra tính dinh dưỡng cho khẩu phần tính theo 100g.
     */
    public function test_calculates_nutrition_for_100g_food(): void
    {
        $food = new Food([
            'name' => 'Ức gà luộc',
            'unit' => '100g',
            'calories' => 165,
            'protein' => 31,
            'carb' => 0,
            'fat' => 3.6,
        ]);

        $food->forceFill(['id' => 1]);

        $service = new NutritionService();

        $result = $service->calculate($food, 150);

        $this->assertSame(1, $result['food_id']);
        $this->assertSame('100g', $result['unit_at_log']);
        $this->assertSame(150.0, $result['quantity_g']);

        $this->assertSame(247.5, $result['calories']);
        $this->assertSame(46.5, $result['protein']);
        $this->assertSame(0.0, $result['carb']);
        $this->assertSame(5.4, $result['fat']);
    }

    /**
     * Kiểm tra tính dinh dưỡng cho khẩu phần tính theo 100ml.
     */
    public function test_calculates_nutrition_for_100ml_food(): void
    {
        $food = new Food([
            'name' => 'Sữa tươi không đường',
            'unit' => '100ml',
            'calories' => 61,
            'protein' => 3.2,
            'carb' => 4.8,
            'fat' => 3.3,
        ]);

        $food->forceFill(['id' => 2]);

        $service = new NutritionService();

        $result = $service->calculate($food, 250);

        $this->assertSame('100ml', $result['unit_at_log']);
        $this->assertSame(250.0, $result['quantity_g']);

        $this->assertSame(152.5, $result['calories']);
        $this->assertSame(8.0, $result['protein']);
        $this->assertSame(12.0, $result['carb']);
        $this->assertSame(8.25, $result['fat']);
    }

    /**
     * Không chấp nhận khẩu phần bằng 0.
     */
    public function test_rejects_zero_quantity(): void
    {
        $food = new Food([
            'unit' => '100g',
            'calories' => 100,
            'protein' => 10,
            'carb' => 20,
            'fat' => 5,
        ]);

        $service = new NutritionService();

        $this->expectException(InvalidArgumentException::class);

        $service->calculate($food, 0);
    }

    /**
     * Không chấp nhận khẩu phần âm.
     */
    public function test_rejects_negative_quantity(): void
    {
        $food = new Food([
            'unit' => '100g',
            'calories' => 100,
            'protein' => 10,
            'carb' => 20,
            'fat' => 5,
        ]);

        $service = new NutritionService();

        $this->expectException(InvalidArgumentException::class);

        $service->calculate($food, -50);
    }
}
