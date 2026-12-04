<?php

namespace Database\Seeders;

use App\Models\Exercise;

class WorkoutPlanDemoSeeder extends DemoSeeder
{
    protected function seedDemo(): void
    {
        $coach = $this->demoUser(2, 'coach1@gmail.com');
        $member = $this->demoUser(4, 'an@gmail.com');

        $plan = $coach->coachedWorkoutPlans()->firstOrCreate(
            ['name' => 'FitTrack Demo — Làm quen với 5 buổi tập'],
            [
                'description' => 'Giáo án mẫu để xem lịch tập và thử theo dõi tiến độ từng buổi.',
                'level' => 'beginner',
                'duration_weeks' => 1,
                'is_premium' => false,
                'is_active' => true,
            ],
        );

        // Chạy lại seeder không ghi đè lịch hoặc tiến độ mà người dùng đã sửa.
        if (! $plan->wasRecentlyCreated) {
            return;
        }

        $schedule = [
            1 => ['Đi bộ nhanh', 15],
            2 => ['Giãn cơ toàn thân', 10],
            3 => ['Đi bộ nhanh', 20],
            4 => ['Yoga chào mặt trời', 10],
            5 => ['Giãn cơ toàn thân', 15],
        ];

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
}
