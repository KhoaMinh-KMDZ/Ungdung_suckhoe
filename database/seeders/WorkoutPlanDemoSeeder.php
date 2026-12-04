<?php

namespace Database\Seeders;

use App\Models\Exercise;
use App\Models\User;
use App\Models\WorkoutPlan;

class WorkoutPlanDemoSeeder extends DemoSeeder
{
    protected function seedDemo(): void
    {
        $coach = $this->demoUser(2, 'coach1@gmail.com');
        $member = $this->demoUser(4, 'an@gmail.com');

        $plan = $this->seedPlan($coach, 'FitTrack Demo — Làm quen với 5 buổi tập', false, [
            1 => ['Đi bộ nhanh', 15],
            2 => ['Giãn cơ toàn thân', 10],
            3 => ['Đi bộ nhanh', 20],
            4 => ['Yoga chào mặt trời', 10],
            5 => ['Giãn cơ toàn thân', 15],
        ]);

        $this->seedPlan($coach, 'FitTrack Demo — Yoga và vận động nhẹ Premium', true, [
            1 => ['Yoga chào mặt trời', 15],
            2 => ['Đi bộ nhanh', 25],
            3 => ['Giãn cơ toàn thân', 20],
        ]);

        if (! $plan->wasRecentlyCreated) {
            return;
        }

        $enrollment = $member->workoutEnrollments()->create([
            'workout_plan_id' => $plan->id,
            'started_at' => today()->subDays(2)->toDateString(),
            'status' => 'active',
        ]);

        foreach ([1 => 2, 2 => 1] as $day => $daysAgo) {
            $enrollment->completions()->create([
                'workout_plan_id' => $plan->id,
                'day_number' => $day,
                'completed_at' => now()->subDays($daysAgo),
            ]);
        }
    }

    private function seedPlan(User $coach, string $name, bool $premium, array $schedule): WorkoutPlan
    {
        $plan = $coach->coachedWorkoutPlans()->firstOrCreate(['name' => $name], [
            'description' => 'Giáo án mẫu để xem lịch tập và thử theo dõi tiến độ từng buổi.',
            'level' => 'beginner',
            'duration_weeks' => 1,
            'is_premium' => $premium,
            'is_active' => true,
        ]);

        // Giữ lịch và tiến độ đã lưu khi chạy lại seeder.
        if (! $plan->wasRecentlyCreated) {
            return $plan;
        }

        foreach ($schedule as $day => [$exercise, $minutes]) {
            $exerciseId = Exercise::query()->where('name', $exercise)->firstOrFail()->id;
            $plan->days()->create(['day_number' => $day]);
            $plan->items()->create([
                'day_number' => $day,
                'exercise_id' => $exerciseId,
                'duration_minutes' => $minutes,
                'sort_order' => 1,
            ]);
        }

        return $plan;
    }
}
