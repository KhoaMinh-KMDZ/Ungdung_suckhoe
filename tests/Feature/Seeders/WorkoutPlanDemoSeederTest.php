<?php

namespace Tests\Feature\Seeders;

use App\Models\User;
use Database\Seeders\WorkoutPlanDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkoutPlanDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seed_has_a_five_day_plan_and_preserves_progress_when_rerun(): void
    {
        $this->seed();

        $coach = User::findOrFail(2);
        $plan = $coach->coachedWorkoutPlans()->where('is_premium', false)->sole();
        $premium = $coach->coachedWorkoutPlans()->where('is_premium', true)->sole();
        $enrollment = User::findOrFail(4)->workoutEnrollments()->sole();

        $this->assertSame($plan->id, (int) $enrollment->workout_plan_id);
        $this->assertFalse($plan->is_premium);
        $this->assertSame(5, $plan->items()->count());
        $this->assertSame(3, $premium->days()->count());
        $this->assertSame(3, $premium->items()->count());
        $this->assertDatabaseHas('user_workout_plan_progress', [
            'user_workout_plan_id' => $enrollment->id,
            'completed_days' => 2,
            'progress_percent' => 40,
        ]);

        $enrollment->completions()->where('day_number', 2)->delete();
        $this->seed(WorkoutPlanDemoSeeder::class);

        $this->assertDatabaseCount('workout_plans', 2);
        $this->assertDatabaseHas('user_workout_plan_progress', [
            'user_workout_plan_id' => $enrollment->id,
            'completed_days' => 1,
            'progress_percent' => 20,
        ]);
    }
}
