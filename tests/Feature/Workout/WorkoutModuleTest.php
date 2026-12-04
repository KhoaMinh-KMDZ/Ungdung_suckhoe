<?php

namespace Tests\Feature\Workout;

use App\Models\Exercise;
use App\Models\MembershipPlan;
use App\Models\MuscleGroup;
use App\Models\User;
use App\Models\WorkoutPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class WorkoutModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_exercise_library_filters_by_difficulty_and_excludes_hidden_exercises(): void
    {
        $this->createExercise('Hít đất cơ bản');
        $this->createExercise('Squat đã ẩn', ['is_active' => false]);
        $this->createExercise('Kéo xà nâng cao', ['difficulty' => 'advanced']);

        $this->get(route('workout.exercises.index', ['difficulty' => 'beginner']))
            ->assertOk()
            ->assertSee('Hít đất cơ bản')
            ->assertDontSee('Squat đã ẩn')
            ->assertDontSee('Kéo xà nâng cao');
    }

    public function test_workout_log_calculates_calories_and_protects_the_owners_entry(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $exercise = $this->createExercise('Đạp xe');
        $date = today()->toDateString();

        $this->actingAs($owner)
            ->post(route('workout.logs.store'), [
                'exercise_id' => $exercise->id,
                'log_date' => $date,
                'duration_minutes' => 20,
            ])
            ->assertRedirect(route('workout.logs.index', ['date' => $date]));

        $log = $owner->workoutLogs()->sole();

        // 20 phút × 6 kcal/phút = 120 kcal.
        $this->assertSame(120.0, (float) $log->calories_burned);
        $other->workoutLogs()->create([
            'exercise_id' => $exercise->id,
            'log_date' => $date,
            'duration_minutes' => 10,
            'calories_burned' => 60,
        ]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('caloriesBurnedToday', 120.0)
            ->assertViewHas('burnedChartData', [0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 120.0])
            ->assertSee('Calo đốt từ tập luyện hôm nay:');

        $this->actingAs($other)
            ->delete(route('workout.logs.destroy', $log))
            ->assertForbidden();

        $this->assertDatabaseHas('workout_logs', ['id' => $log->id]);
    }

    public function test_learner_can_start_a_plan_and_each_session_counts_once(): void
    {
        $learner = User::factory()->create();
        $plan = $this->createWorkoutPlan();
        $detailUrl = route('workout.plans.show', $plan);
        $startUrl = route('workout.plans.start', $plan);

        $this->actingAs($learner)->post($startUrl)->assertRedirect($detailUrl);
        $this->post($startUrl)->assertRedirect($detailUrl);

        $enrollment = $learner->workoutEnrollments()->sole();
        $firstDayUrl = route('workout.plans.days.complete', [
            'workoutPlan' => $plan,
            'dayNumber' => 1,
        ]);

        $this->post($firstDayUrl)->assertRedirect($detailUrl);
        $this->post($firstDayUrl)->assertRedirect($detailUrl);

        $this->assertDatabaseCount('user_plan_day_completions', 1);
        $this->assertDatabaseHas('user_workout_plan_progress', [
            'user_workout_plan_id' => $enrollment->id,
            'completed_days' => 1,
            'total_days' => 2,
            'progress_percent' => 50,
        ]);

        $this->post(route('workout.plans.days.complete', [
            'workoutPlan' => $plan,
            'dayNumber' => 2,
        ]))->assertRedirect($detailUrl);

        $this->assertDatabaseHas('user_workout_plan_progress', [
            'user_workout_plan_id' => $enrollment->id,
            'completed_days' => 2,
            'progress_percent' => 100,
        ]);
        $this->assertSame('completed', $enrollment->fresh()->status);
    }

    public function test_only_the_owner_coach_can_view_the_plan_students(): void
    {
        $plan = $this->createWorkoutPlan();
        $otherCoach = User::factory()->coach()->create();
        $url = route('coach.workout-plans.students', $plan);

        $this->actingAs($plan->coach)->get($url)->assertOk();
        $this->actingAs($otherCoach)->get($url)->assertForbidden();
    }

    public function test_premium_plan_requires_a_subscription_that_is_still_valid(): void
    {
        $learner = User::factory()->create();
        $plan = $this->createWorkoutPlan(isPremium: true);
        $detailUrl = route('workout.plans.show', $plan);
        $startUrl = route('workout.plans.start', $plan);

        $this->actingAs($learner)->get($detailUrl)->assertForbidden();
        $this->post($startUrl)->assertForbidden();

        $package = MembershipPlan::create([
            'name' => 'Premium Tháng kiểm thử',
            'price' => 99000,
            'duration_days' => 30,
            'is_active' => true,
        ]);

        $this->post(route('membership.activate', $package), [
            'request_id' => (string) Str::uuid(),
        ])->assertRedirect(route('membership.index'));

        $this->get($detailUrl)
            ->assertOk()
            ->assertSee('Giáo án Premium chuyên sâu')
            ->assertSee('Lời khuyên HLV cho buổi 1:')
            ->assertSee('Hướng dẫn 2 pha')
            ->assertSee('Ghi nhật ký');
        $this->post($startUrl)->assertRedirect($detailUrl);

        $this->travelTo(today()->addDays(30), function () use ($detailUrl, $plan): void {
            $this->get($detailUrl)->assertForbidden();

            $this->post(route('workout.plans.days.complete', [
                'workoutPlan' => $plan,
                'dayNumber' => 1,
            ]))->assertForbidden();
        });
    }

    public function test_exercise_guide_page_gates_detailed_steps_behind_premium_and_membership_buttons_reflect_active_plan(): void
    {
        $learner = User::factory()->create();
        $exercise = $this->createExercise('Hít đất kiểm thử', ['instructions' => 'Chống tay rộng bằng vai.']);

        $freePlan = MembershipPlan::create([
            'name' => 'Free',
            'price' => 0,
            'duration_days' => 0,
            'is_active' => true,
        ]);

        $premiumPlan = MembershipPlan::create([
            'name' => 'Premium Tháng',
            'price' => 99000,
            'duration_days' => 30,
            'is_active' => true,
        ]);

        // Người dùng Free xem trang hướng dẫn: chỉ thấy phần cơ bản và khung khóa Premium.
        $this->actingAs($learner)
            ->get(route('workout.exercises.show', $exercise))
            ->assertOk()
            ->assertSee('Bước chuẩn bị cơ bản')
            ->assertSee('Nội dung dành cho gói Premium')
            ->assertDontSee('Cách thực hiện chi tiết từng bước');

        // Trên trang gói hội viên lúc đang dùng Free: hiện trạng thái đang dùng gói này và nút thanh toán cho Premium.
        $this->actingAs($learner)
            ->get(route('membership.index'))
            ->assertOk()
            ->assertSee('Bạn đang sử dụng gói này')
            ->assertSee('Thanh toán mô phỏng')
            ->assertDontSee('Chọn gói này');

        // Kích hoạt Premium: nút Premium đổi thành vàng "Bạn đang sử dụng gói này", còn Free hiện "Chọn gói này".
        $this->actingAs($learner)
            ->post(route('membership.activate', $premiumPlan), [
                'request_id' => (string) Str::uuid(),
            ])
            ->assertRedirect(route('membership.index'));

        $this->actingAs($learner)
            ->get(route('membership.index'))
            ->assertOk()
            ->assertSee('Bạn đang sử dụng gói này')
            ->assertSee('Chọn gói này')
            ->assertDontSee('Thanh toán mô phỏng');

        // Sau khi có Premium: trang hướng dẫn bài tập mở khóa đầy đủ chi tiết.
        $this->actingAs($learner)
            ->get(route('workout.exercises.show', $exercise))
            ->assertOk()
            ->assertSee('Cách thực hiện chi tiết từng bước')
            ->assertSee('Nên làm gì & Mẹo kỹ thuật chuẩn')
            ->assertSee('Lỗi sai thường gặp cần tránh')
            ->assertDontSee('Nội dung dành cho gói Premium');

        // Bấm "Chọn gói này" ở Free -> quay lại gói Free và khóa lại phần chi tiết Premium.
        $this->actingAs($learner)
            ->post(route('membership.switch-free'))
            ->assertRedirect(route('membership.index'));

        $this->actingAs($learner)
            ->get(route('workout.exercises.show', $exercise))
            ->assertOk()
            ->assertSee('Nội dung dành cho gói Premium')
            ->assertDontSee('Cách thực hiện chi tiết từng bước');

        // Bấm "Ghi nhận buổi tập này" / "Ghi nhật ký" từ giáo án -> tự điền bài tập, số phút, số hiệp, số lần và nút Quay lại về đúng trang trước.
        $this->actingAs($learner)
            ->get(route('workout.logs.create', [
                'exercise_id' => $exercise->id,
                'duration_minutes' => 12,
                'sets' => 4,
                'reps' => 8,
                'return_to' => '/workout/plans/6#day-1',
            ]))
            ->assertOk()
            ->assertViewHas('workoutLog', fn ($log) => (int) $log->exercise_id === $exercise->id
                && (int) $log->duration_minutes === 12
                && (int) $log->sets === 4
                && (int) $log->reps === 8)
            ->assertSee(url('/workout/plans/6#day-1'), false);

        // Chặn open-redirect trên return_to (chỉ chấp nhận đường dẫn nội bộ bắt đầu bằng /).
        $this->actingAs($learner)
            ->get(route('workout.logs.create', ['return_to' => 'https://evil.example.com']))
            ->assertOk()
            ->assertDontSee('https://evil.example.com');

        $this->actingAs($learner)
            ->get(route('workout.logs.create'))
            ->assertOk()
            ->assertViewHas('workoutLog', fn ($log) => $log->exercise_id === null);

        // Kiểm tra Coach giữ đúng khu vực đang đứng khi bấm Hồ sơ sức khỏe & Thư viện bài tập.
        $coach = User::factory()->coach()->create();

        // Đang ở khu vực Coach/PT -> bấm Hồ sơ sức khỏe & Thư viện bài tập vẫn ở Cổng Huấn luyện viên.
        $this->actingAs($coach)
            ->get(route('coach.workout-plans.index'))
            ->assertOk()
            ->assertSee('Cổng Huấn luyện viên');

        $this->actingAs($coach)
            ->get(route('health.profile.edit'))
            ->assertOk()
            ->assertSee('Cổng Huấn luyện viên')
            ->assertSee('Vào khu vực người tập');

        $this->actingAs($coach)
            ->get(route('workout.exercises.index'))
            ->assertOk()
            ->assertSee('Cổng Huấn luyện viên');

        // Chuyển sang khu vực người tập (/dashboard) -> bấm Hồ sơ sức khỏe & Thư viện bài tập vẫn ở khu vực người tập!
        $this->actingAs($coach)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tổng quan hôm nay')
            ->assertDontSee('Cổng Huấn luyện viên');

        $this->actingAs($coach)
            ->get(route('health.profile.edit'))
            ->assertOk()
            ->assertSee('Tổng quan hôm nay')
            ->assertDontSee('Cổng Huấn luyện viên');

        $this->actingAs($coach)
            ->get(route('workout.exercises.index'))
            ->assertOk()
            ->assertSee('Tổng quan hôm nay')
            ->assertDontSee('Cổng Huấn luyện viên');

        // Riêng Coach/PT: có gói Coach/PT (0 đ, Không giới hạn, Đặc trưng riêng cho Coach/PT) và các gói khác hiện "Khóa",
        // còn trang chi tiết bài tập không hiện nhãn vàng "Hướng dẫn chi tiết Premium đã mở khóa".
        $this->actingAs($coach)
            ->get(route('membership.index'))
            ->assertOk()
            ->assertSee('Đặc trưng riêng cho Coach/PT')
            ->assertSee('Bạn đang sử dụng gói này')
            ->assertSee('Khóa')
            ->assertDontSee('Thanh toán mô phỏng');

        $this->actingAs($coach)
            ->get(route('workout.exercises.show', $exercise))
            ->assertOk()
            ->assertSee('Cách thực hiện chi tiết từng bước')
            ->assertDontSee('Hướng dẫn chi tiết Premium đã mở khóa');

        // Người dùng thường không thấy gói Coach/PT.
        $this->actingAs($learner)
            ->get(route('membership.index'))
            ->assertOk()
            ->assertDontSee('Đặc trưng riêng cho Coach/PT');

        // Admin thấy dòng gói Coach/PT như các gói bình thường (có Sửa và Ẩn gói) và nút Thêm gói hội viên bị khóa.
        $coachPlan = MembershipPlan::create([
            'name' => 'Coach/PT',
            'price' => 0,
            'duration_days' => 0,
            'description' => 'Đặc trưng riêng cho Coach/PT',
            'is_active' => true,
        ]);
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get(route('admin.membership-plans.index'))
            ->assertOk()
            ->assertSee('Coach/PT')
            ->assertSee(route('admin.membership-plans.edit', $coachPlan))
            ->assertSee('Thêm gói hội viên (Đã khóa)');

        $this->actingAs($admin)
            ->get(route('admin.membership-plans.create'))
            ->assertRedirect(route('admin.membership-plans.index'));

        $this->assertNotNull($freePlan->id);
    }

    private function createExercise(string $name, array $overrides = []): Exercise
    {
        $group = MuscleGroup::firstOrCreate(
            ['name' => 'Nhóm cơ kiểm thử'],
            ['is_active' => true]
        );

        return $group->exercises()->create(array_replace([
            'name' => $name,
            'difficulty' => 'beginner',
            'calories_per_min' => 6,
            'is_active' => true,
        ], $overrides));
    }

    private function createWorkoutPlan(bool $isPremium = false): WorkoutPlan
    {
        $coach = User::factory()->coach()->create();
        $exercise = $this->createExercise('Bài tập trong giáo án');

        $plan = $coach->coachedWorkoutPlans()->create([
            'name' => 'Giáo án kiểm thử',
            'level' => 'beginner',
            'duration_weeks' => 1,
            'is_premium' => $isPremium,
            'is_active' => true,
        ]);

        foreach ([1, 2] as $dayNumber) {
            $plan->days()->create(['day_number' => $dayNumber]);

            $plan->items()->create([
                'day_number' => $dayNumber,
                'exercise_id' => $exercise->id,
                'sets' => 3,
                'reps' => 10,
                'sort_order' => 1,
            ]);
        }

        return $plan;
    }
}
