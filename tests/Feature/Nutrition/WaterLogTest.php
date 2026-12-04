<?php

namespace Tests\Feature\Nutrition;

use App\Models\HealthProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WaterLogTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Kiểm tra danh sách chỉ hiển thị nhật ký của người dùng hiện tại.
     */
    public function test_index_only_displays_the_authenticated_users_water_logs(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $today = today()->toDateString();

        $user->waterLogs()->create([
            'log_date' => $today,
            'amount_ml' => 500,
        ]);

        $otherUser->waterLogs()->create([
            'log_date' => $today,
            'amount_ml' => 900,
        ]);

        $this->actingAs($user)
            ->get(route('nutrition.water-logs.index'))
            ->assertOk()
            ->assertSee('500 ml')
            ->assertDontSee('900 ml')
            ->assertViewHas('waterLogs', fn ($logs) => $logs->total() === 1)
            ->assertViewHas('dailyTotal', 500);
    }

    /**
     * Kiểm tra biểu mẫu ghi nhận lượng nước.
     */
    public function test_create_form_displays_the_water_log_fields(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('nutrition.water-logs.create'))
            ->assertOk()
            ->assertSee('name="log_date"', false)
            ->assertSee('name="amount_ml"', false)
            ->assertViewHas('today');
    }

    /**
     * Kiểm tra người dùng có thể ghi nhận lượng nước.
     */
    public function test_user_can_store_water_log(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->actingAs($user)
            ->post(route('nutrition.water-logs.store'), [
                'log_date' => today()->toDateString(),
                'amount_ml' => '500',

                // Thử gửi ID tài khoản khác.
                'user_id' => $otherUser->id,
            ])
            ->assertRedirect(route('nutrition.water-logs.index', ['date' => today()->toDateString()]))
            ->assertSessionHas('success');

        $waterLog = $user->waterLogs()->sole();

        // Nhật ký phải thuộc tài khoản đang đăng nhập.
        $this->assertSame($user->id, $waterLog->user_id);
        $this->assertSame(500, $waterLog->amount_ml);

        $this->assertDatabaseHas('water_logs', [
            'user_id' => $user->id,
            'amount_ml' => 500,
        ]);

        $this->assertDatabaseCount('water_logs', 1);
    }

    /**
     * Kiểm tra tổng lượng nước được tính theo ngày.
     */
    public function test_index_calculates_daily_water_total_and_progress(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $today = today()->toDateString();
        $yesterday = today()->subDay()->toDateString();

        HealthProfile::factory()
            ->for($user)
            ->create([
                'water_goal_ml' => 2500,
            ]);

        // Hai lần uống nước trong ngày.
        $user->waterLogs()->createMany([
            [
                'log_date' => $today,
                'amount_ml' => 250,
            ],
            [
                'log_date' => $today,
                'amount_ml' => 250,
            ],
            [
                'log_date' => $yesterday,
                'amount_ml' => 1000,
            ],
        ]);

        // Nhật ký của tài khoản khác không được tính vào.
        $otherUser->waterLogs()->create([
            'log_date' => $today,
            'amount_ml' => 1500,
        ]);

        $this->actingAs($user)
            ->get(route('nutrition.water-logs.index'))
            ->assertOk()
            ->assertViewHas('dailyTotal', 500)
            ->assertViewHas('waterGoal', 2500)
            ->assertViewHas('waterProgress', 20.0)
            ->assertViewHas('waterLogs', fn ($logs) => $logs->total() === 2);

        $this->get(route('nutrition.water-logs.index', ['date' => $yesterday]))
            ->assertOk()
            ->assertViewHas('dailyTotal', 1000)
            ->assertViewHas('waterProgress', 40.0)
            ->assertViewHas('waterLogs', fn ($logs) => $logs->total() === 1)
            ->assertSee('name="log_date" value="'.$yesterday.'"', false);

        $this->post(route('nutrition.water-logs.store'), ['log_date' => $yesterday, 'amount_ml' => 250])
            ->assertRedirect(route('nutrition.water-logs.index', ['date' => $yesterday]));
    }

    /**
     * Kiểm tra người dùng có thể cập nhật nhật ký uống nước.
     */
    public function test_user_can_update_own_water_log(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $waterLog = $user->waterLogs()->create([
            'log_date' => today()->toDateString(),
            'amount_ml' => 250,
        ]);

        $this->actingAs($user)
            ->get(route('nutrition.water-logs.edit', $waterLog->id))
            ->assertOk()
            ->assertSee('name="amount_ml"', false);

        $this->put(
            route('nutrition.water-logs.update', $waterLog->id),
            [
                'log_date' => today()->toDateString(),
                'amount_ml' => '500',
                'user_id' => $otherUser->id,
            ]
        )
            ->assertRedirect(route('nutrition.water-logs.index', ['date' => today()->toDateString()]))
            ->assertSessionHas('success');

        $updatedLog = $waterLog->fresh();

        $this->assertSame($user->id, $updatedLog->user_id);
        $this->assertSame(500, $updatedLog->amount_ml);

        $this->assertDatabaseHas('water_logs', [
            'id' => $waterLog->id,
            'user_id' => $user->id,
            'amount_ml' => 500,
        ]);
    }

    /**
     * Kiểm tra xóa nhật ký uống nước.
     */
    public function test_user_can_delete_own_water_log(): void
    {
        $user = User::factory()->create();

        $waterLog = $user->waterLogs()->create([
            'log_date' => today()->toDateString(),
            'amount_ml' => 500,
        ]);

        $this->actingAs($user)
            ->delete(route('nutrition.water-logs.destroy', $waterLog->id))
            ->assertRedirect(route('nutrition.water-logs.index', ['date' => today()->toDateString()]))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('water_logs', [
            'id' => $waterLog->id,
        ]);

        $this->assertDatabaseCount('water_logs', 0);
    }

    /**
     * Không cho phép người khác chỉnh sửa hoặc xóa nhật ký.
     */
    public function test_non_owners_cannot_access_or_modify_other_users_water_logs(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $waterLog = $owner->waterLogs()->create([
            'log_date' => today()->toDateString(),
            'amount_ml' => 500,
        ]);

        $this->actingAs($otherUser);

        $this->get(route('nutrition.water-logs.edit', $waterLog->id))
            ->assertNotFound();

        $this->put(
            route('nutrition.water-logs.update', $waterLog->id),
            [
                'log_date' => today()->toDateString(),
                'amount_ml' => 1000,
            ]
        )->assertNotFound();

        $this->delete(route('nutrition.water-logs.destroy', $waterLog->id))
            ->assertNotFound();

        // Nhật ký của chủ sở hữu vẫn được giữ nguyên.
        $this->assertModelExists($waterLog);

        $this->assertDatabaseHas('water_logs', [
            'id' => $waterLog->id,
            'user_id' => $owner->id,
            'amount_ml' => 500,
        ]);
    }

    /**
     * Kiểm tra các dữ liệu nhật ký không hợp lệ.
     */
    #[DataProvider('invalidWaterLogs')]
    public function test_invalid_water_log_data_is_rejected(
        string $field,
        mixed $value
    ): void {
        $user = User::factory()->create();

        $data = [
            'log_date' => today()->toDateString(),
            'amount_ml' => '500',
        ];

        $data[$field] = $value;

        $this->actingAs($user)
            ->from(route('nutrition.water-logs.create'))
            ->post(route('nutrition.water-logs.store'), $data)
            ->assertRedirect(route('nutrition.water-logs.create'))
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('water_logs', 0);
    }

    /**
     * Các trường hợp dữ liệu không hợp lệ.
     */
    public static function invalidWaterLogs(): array
    {
        return [
            ['log_date', 'invalid-date'],
            ['log_date', '0999-12-31'],
            ['log_date', '2099-12-31'],
            ['amount_ml', '0'],
            ['amount_ml', '-1'],
            ['amount_ml', '1.5'],
            ['amount_ml', 'abc'],
            ['amount_ml', '4294967296'],
        ];
    }

    /**
     * Kiểm tra Dashboard tổng hợp lượng nước và mục tiêu.
     */
    public function test_dashboard_displays_daily_water_total_and_goal(): void
    {
        $user = User::factory()->create();

        $today = today()->toDateString();

        HealthProfile::factory()
            ->for($user)
            ->create([
                'water_goal_ml' => 2500,
            ]);

        $user->waterLogs()->createMany([
            [
                'log_date' => $today,
                'amount_ml' => 250,
            ],
            [
                'log_date' => $today,
                'amount_ml' => 250,
            ],
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('todayWaterTotal', 500)
            ->assertViewHas('waterGoal', 2500)
            ->assertViewHas('waterProgress', 20.0);
    }

    /**
     * Kiểm tra Dashboard khi người dùng chưa có dữ liệu uống nước.
     */
    public function test_dashboard_displays_zero_when_user_has_no_water_logs(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('todayWaterTotal', 0)
            ->assertViewHas('waterGoal', 2000)
            ->assertViewHas('waterProgress', 0.0);
    }

    /**
     * Khách chưa đăng nhập không được truy cập chức năng uống nước.
     */
    public function test_guests_cannot_access_water_log_routes(): void
    {
        $user = User::factory()->create();

        $waterLog = $user->waterLogs()->create([
            'log_date' => today()->toDateString(),
            'amount_ml' => 500,
        ]);

        $this->get(route('nutrition.water-logs.index'))
            ->assertRedirect(route('login'));

        $this->get(route('nutrition.water-logs.create'))
            ->assertRedirect(route('login'));

        $this->post(route('nutrition.water-logs.store'))
            ->assertRedirect(route('login'));

        $this->get(route('nutrition.water-logs.edit', $waterLog->id))
            ->assertRedirect(route('login'));

        $this->put(route('nutrition.water-logs.update', $waterLog->id))
            ->assertRedirect(route('login'));

        $this->delete(route('nutrition.water-logs.destroy', $waterLog->id))
            ->assertRedirect(route('login'));
    }
}
