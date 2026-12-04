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

        $this->get($detailUrl)->assertOk();
        $this->post($startUrl)->assertRedirect($detailUrl);

        $this->travelTo(today()->addDays(30), function () use ($detailUrl, $plan): void {
            $this->get($detailUrl)->assertForbidden();

            $this->post(route('workout.plans.days.complete', [
                'workoutPlan' => $plan,
                'dayNumber' => 1,
            ]))->assertForbidden();
        });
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
