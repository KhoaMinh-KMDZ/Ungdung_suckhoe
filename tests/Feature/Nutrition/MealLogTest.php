<?php

namespace Tests\Feature\Nutrition;

use App\Models\Food;
use App\Models\MealLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MealLogTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Kiểm tra danh sách chỉ hiển thị nhật ký của người dùng hiện tại.
     */
    public function test_index_only_displays_the_authenticated_users_meal_logs(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $ownFood = $this->makeFood(['name' => 'Thuc pham cua toi']);
        $otherFood = $this->makeFood(['name' => 'Thuc pham cua nguoi khac']);

        $this->makeMealLog($user, $ownFood);
        $this->makeMealLog($otherUser, $otherFood);

        $this->actingAs($user)
            ->get(route('nutrition.meal-logs.index'))
            ->assertOk()
            ->assertSee('Thuc pham cua toi')
            ->assertDontSee('Thuc pham cua nguoi khac')
            ->assertViewHas('mealLogs', fn ($logs) => $logs->total() === 1);
    }

    /**
     * Kiểm tra biểu mẫu chỉ hiển thị thực phẩm đang hoạt động.
     */
    public function test_create_form_only_displays_active_foods(): void
    {
        $user = User::factory()->create();

        $activeFood = $this->makeFood([
            'name' => 'Thuc pham dang hoat dong',
            'is_active' => true,
        ]);

        $inactiveFood = $this->makeFood([
            'name' => 'Thuc pham da ngung su dung',
            'is_active' => false,
        ]);

        $this->actingAs($user)
            ->get(route('nutrition.meal-logs.create'))
            ->assertOk()
            ->assertSee($activeFood->name)
            ->assertDontSee($inactiveFood->name);
    }

    /**
     * Kiểm tra ghi nhận bữa ăn và tính dinh dưỡng chính xác.
     */
    public function test_user_can_store_meal_log_with_calculated_nutrition(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $food = $this->makeFood();

        $this->actingAs($user)
            ->post(route('nutrition.meal-logs.store'), [
                'food_id' => $food->id,
                'log_date' => now()->toDateString(),
                'meal_type' => 'breakfast',
                'quantity_g' => '150',
                // Thử gửi dữ liệu giả để kiểm tra hệ thống không sử dụng.
                'user_id' => $otherUser->id,
                'calories' => 9999,
                'protein' => 999,
            ])
            ->assertRedirect(route('nutrition.meal-logs.index', ['date' => today()->toDateString()]))
            ->assertSessionHas('success');

        $mealLog = $user->mealLogs()->sole();

        $this->assertSame($user->id, $mealLog->user_id);
        $this->assertSame($food->id, $mealLog->food_id);
        $this->assertSame('150.0', $mealLog->quantity_g);
        $this->assertSame('100g', $mealLog->unit_at_log);
        $this->assertSame('312.00', $mealLog->calories);
        $this->assertSame('30.00', $mealLog->protein);
        $this->assertSame('0.00', $mealLog->carb);
        $this->assertSame('19.50', $mealLog->fat);

        $this->assertDatabaseCount('meal_logs', 1);
    }

    /**
     * Không cho phép ghi nhận thực phẩm đã ngừng sử dụng.
     */
    public function test_inactive_food_cannot_be_added_to_meal_log(): void
    {
        $user = User::factory()->create();

        $food = $this->makeFood([
            'is_active' => false,
        ]);

        $this->actingAs($user)
            ->from(route('nutrition.meal-logs.create'))
            ->post(route('nutrition.meal-logs.store'), [
                'food_id' => $food->id,
                'log_date' => now()->toDateString(),
                'meal_type' => 'breakfast',
                'quantity_g' => '150',
            ])
            ->assertRedirect(route('nutrition.meal-logs.create'))
            ->assertSessionHasErrors('food_id');

        $this->assertDatabaseCount('meal_logs', 0);
    }

    /**
     * Kiểm tra các dữ liệu nhật ký không hợp lệ.
     */
    #[DataProvider('invalidMealLogs')]
    public function test_invalid_meal_log_data_is_rejected(
        string $field,
        mixed $value
    ): void {
        $user = User::factory()->create();
        $food = $this->makeFood();

        $data = [
            'food_id' => $food->id,
            'log_date' => now()->toDateString(),
            'meal_type' => 'breakfast',
            'quantity_g' => '150',
        ];

        $data[$field] = $value;

        $this->actingAs($user)
            ->from(route('nutrition.meal-logs.create'))
            ->post(route('nutrition.meal-logs.store'), $data)
            ->assertRedirect(route('nutrition.meal-logs.create'))
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('meal_logs', 0);
    }

    /**
     * Các trường hợp dữ liệu không hợp lệ.
     */
    public static function invalidMealLogs(): array
    {
        return [
            ['food_id', 999999],
            ['log_date', 'invalid-date'],
            ['log_date', '2099-12-31'],
            ['meal_type', 'midnight'],
            ['quantity_g', '0'],
            ['quantity_g', '-1'],
            ['quantity_g', '10.55'],
            ['quantity_g', '1000000'],
        ];
    }

    /**
     * Kiểm tra chỉnh sửa nhật ký và tính lại dinh dưỡng.
     */
    public function test_user_can_update_meal_log_and_recalculate_nutrition(): void
    {
        $user = User::factory()->create();
        $food = $this->makeFood();

        $mealLog = $this->makeMealLog($user, $food);

        $this->actingAs($user)
            ->get(route('nutrition.meal-logs.edit', $mealLog->id))
            ->assertOk();

        $this->put(
            route('nutrition.meal-logs.update', $mealLog->id),
            [
                'food_id' => $food->id,
                'log_date' => now()->toDateString(),
                'meal_type' => 'lunch',
                'quantity_g' => '200',
            ]
        )
            ->assertRedirect(route('nutrition.meal-logs.index', ['date' => today()->toDateString()]))
            ->assertSessionHas('success');

        $updatedLog = $mealLog->fresh();

        $this->assertSame('lunch', $updatedLog->meal_type);
        $this->assertSame('200.0', $updatedLog->quantity_g);
        $this->assertSame('416.00', $updatedLog->calories);
        $this->assertSame('40.00', $updatedLog->protein);
        $this->assertSame('0.00', $updatedLog->carb);
        $this->assertSame('26.00', $updatedLog->fat);
    }

    /**
     * Kiểm tra nhật ký cũ không thay đổi khi thực phẩm được cập nhật.
     */
    public function test_food_nutrition_changes_do_not_modify_existing_meal_logs(): void
    {
        $user = User::factory()->create();
        $food = $this->makeFood();

        $mealLog = $this->makeMealLog($user, $food);

        // Thay đổi thông tin dinh dưỡng trong thư viện thực phẩm.
        $food->update([
            'calories' => 300,
            'protein' => 25,
            'carb' => 10,
            'fat' => 15,
        ]);

        // Kiểm tra dữ liệu lịch sử vẫn giữ nguyên.
        $mealLog->refresh();

        $this->assertSame('312.00', $mealLog->calories);
        $this->assertSame('30.00', $mealLog->protein);
        $this->assertSame('0.00', $mealLog->carb);
        $this->assertSame('19.50', $mealLog->fat);
    }

    public function test_metadata_edit_preserves_the_nutrition_and_unit_of_an_archived_food(): void
    {
        $user = User::factory()->create();
        $food = $this->makeFood();
        $meal = $this->makeMealLog($user, $food);
        $snapshot = $meal->only(['unit_at_log', 'calories', 'protein', 'carb', 'fat']);
        $food->update(['unit' => '100ml', 'calories' => 300, 'is_active' => false]);

        $this->actingAs($user)->get(route('nutrition.meal-logs.edit', $meal))->assertOk();
        $this->put(route('nutrition.meal-logs.update', $meal), [
            'food_id' => $food->id,
            'log_date' => today()->subDay()->toDateString(),
            'meal_type' => 'dinner',
            'quantity_g' => $meal->quantity_g,
        ])->assertRedirect(route('nutrition.meal-logs.index', ['date' => today()->subDay()->toDateString()]))->assertSessionHasNoErrors();

        $updated = $meal->fresh();
        $this->assertSame($snapshot, $updated->only(array_keys($snapshot)));
        $this->assertSame('dinner', $updated->meal_type);
        $this->assertSame(today()->subDay()->toDateString(), $updated->log_date->toDateString());
    }

    /**
     * Kiểm tra người dùng có thể xóa nhật ký của mình.
     */
    public function test_user_can_delete_own_meal_log(): void
    {
        $user = User::factory()->create();
        $food = $this->makeFood();

        $mealLog = $this->makeMealLog($user, $food);

        $this->actingAs($user)
            ->delete(route('nutrition.meal-logs.destroy', $mealLog->id))
            ->assertRedirect(route('nutrition.meal-logs.index', ['date' => today()->toDateString()]))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('meal_logs', [
            'id' => $mealLog->id,
        ]);

        // Xóa nhật ký không làm mất dữ liệu thực phẩm.
        $this->assertDatabaseHas('foods', [
            'id' => $food->id,
        ]);
    }

    /**
     * Không cho phép người khác xem, sửa hoặc xóa nhật ký.
     */
    public function test_non_owners_cannot_access_or_modify_other_users_meal_logs(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $food = $this->makeFood();
        $mealLog = $this->makeMealLog($owner, $food);

        $this->actingAs($otherUser);

        $this->get(route('nutrition.meal-logs.edit', $mealLog->id))
            ->assertForbidden();

        $this->put(route('nutrition.meal-logs.update', $mealLog->id), [
            'food_id' => $food->id,
            'log_date' => now()->toDateString(),
            'meal_type' => 'lunch',
            'quantity_g' => '200',
        ])->assertForbidden();

        $this->delete(route('nutrition.meal-logs.destroy', $mealLog->id))
            ->assertForbidden();

        // Nhật ký của chủ sở hữu vẫn được giữ nguyên.
        $this->assertModelExists($mealLog);
        $this->assertDatabaseCount('meal_logs', 1);
    }

    /**
     * Tạo thực phẩm phục vụ kiểm thử.
     */
    public function test_selected_day_limits_both_the_rows_and_the_totals(): void
    {
        $user = User::factory()->create();
        $todayFood = $this->makeFood(['name' => 'Món chỉ có hôm nay']);
        $olderFood = $this->makeFood(['name' => 'Món chỉ có hôm qua']);
        $yesterday = today()->subDay()->toDateString();
        $this->makeMealLog($user, $todayFood);
        $this->makeMealLog($user, $olderFood, ['log_date' => $yesterday, 'calories' => 42.5]);

        $this->actingAs($user)->get(route('nutrition.meal-logs.index', ['date' => $yesterday]))
            ->assertOk()->assertSee($olderFood->name)->assertDontSee($todayFood->name)
            ->assertViewHas('nutritionSummary.daily_totals.calories', 42.5);

        $this->get(route('nutrition.meal-logs.create', ['date' => $yesterday]))
            ->assertOk()->assertViewHas('date', $yesterday);

    }

    public function test_large_portions_cannot_overflow_the_database_snapshot_columns(): void
    {
        $user = User::factory()->create();
        $food = $this->makeFood(['calories' => 500]);
        $this->actingAs($user);
        $entry = [
            'food_id' => $food->id,
            'log_date' => today()->toDateString(),
            'meal_type' => 'lunch',
            'quantity_g' => '999999.9',
        ];

        $this->from(route('nutrition.meal-logs.create'))
            ->post(route('nutrition.meal-logs.store'), $entry)
            ->assertSessionHasErrors('quantity_g');
        $this->assertDatabaseCount('meal_logs', 0);

        $meal = $this->makeMealLog($user, $food);
        $this->from(route('nutrition.meal-logs.edit', $meal))
            ->put(route('nutrition.meal-logs.update', $meal), $entry)
            ->assertSessionHasErrors('quantity_g');
        $this->assertSame('150.0', $meal->fresh()->quantity_g);

        $food->update(['unit' => '100ml']);
        $entry['quantity_g'] = '200.0';
        $this->put(route('nutrition.meal-logs.update', $meal), $entry)
            ->assertSessionHasErrors('quantity_g');
        $this->assertSame('100g', $meal->fresh()->unit_at_log);
    }

    private function makeFood(array $attributes = []): Food
    {
        return Food::factory()->create(array_merge([
            'name' => 'Ca hoi kiem thu',
            'category' => 'Thit & hai san',
            'unit' => '100g',
            'calories' => 208,
            'protein' => 20,
            'carb' => 0,
            'fat' => 13,
            'is_active' => true,
        ], $attributes));
    }

    /**
     * Tạo nhật ký ăn uống phục vụ kiểm thử.
     */
    private function makeMealLog(
        User $user,
        Food $food,
        array $attributes = []
    ): MealLog {
        return $user->mealLogs()->create(array_merge([
            'food_id' => $food->id,
            'log_date' => now()->toDateString(),
            'meal_type' => 'breakfast',
            'quantity_g' => '150.0',
            'unit_at_log' => $food->unit,
            'calories' => '312.00',
            'protein' => '30.00',
            'carb' => '0.00',
            'fat' => '19.50',
        ], $attributes));
    }
}
