<?php

namespace App\Http\Controllers\Workout;

use App\Http\Controllers\Controller;
use App\Models\Exercise;
use App\Models\User;
use App\Models\WorkoutPlan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WorkoutPlanController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $levels = Exercise::DIFFICULTIES;
        $level = $request->query('level');

        if (!is_string($level) || !isset($levels[$level])) {
            $level = null;
        }

        $enrolledPlanIds = $user->workoutEnrollments()
            ->whereIn('status', ['active', 'completed'])
            ->select('workout_plan_id');

        $plans = WorkoutPlan::query()
            ->where(function ($query) use ($enrolledPlanIds) {
                $query->where('is_active', true)
                    ->orWhereIn('id', $enrolledPlanIds);
            })
            ->when($level, fn($query) => $query->where('level', $level))
            ->with('coach:id,name')
            ->withCount('days')
            ->latest('id')
            ->paginate(12);

        $hasPremium = $user->role === User::ROLE_COACH || $user->subscriptions()->currentPremium()->exists();

        return view('workout.plans.index', compact('plans', 'levels', 'level', 'hasPremium'));
    }

    public function show(Request $request, WorkoutPlan $workoutPlan): View
    {
        $user = $request->user();

        $enrollment = $user->workoutEnrollments()
            ->where('workout_plan_id', $workoutPlan->id)
            ->first();

        abort_unless($workoutPlan->is_active || $enrollment !== null, 404);

        $this->authorizePremium($user, $workoutPlan);

        $workoutPlan->load([
            'coach:id,name',
            'days',
            'items.exercise:id,name,calories_per_min,muscle_group_id',
            'items.exercise.muscleGroup:id,name',
        ]);

        $itemsByDay = $workoutPlan->items->groupBy('day_number');
        $levels = Exercise::DIFFICULTIES;
        $hasPremium = $user->role === User::ROLE_COACH || $user->subscriptions()->currentPremium()->exists();

        $dayStats = [];
        $totalMinutes = 0;
        $totalCalories = 0;

        foreach ($workoutPlan->days as $day) {
            $dayItems = $itemsByDay->get($day->day_number, collect());
            $dayMinutes = 0;
            $dayCalories = 0.0;
            $groupNames = [];

            foreach ($dayItems as $item) {
                $minutes = $item->duration_minutes
                    ? (int) $item->duration_minutes
                    : max(3, (int) round(((int) ($item->sets ?? 3)) * 2.5));
                $rate = (float) ($item->exercise?->calories_per_min ?? 5.0);

                $dayMinutes += $minutes;
                $dayCalories += $minutes * $rate;

                if ($item->exercise?->muscleGroup?->name) {
                    $groupNames[] = $item->exercise->muscleGroup->name;
                }
            }

            $uniqueGroups = array_values(array_unique($groupNames));
            $coachTip = $this->coachTipForDay($uniqueGroups, $workoutPlan->level);

            $dayStats[(int) $day->day_number] = [
                'minutes' => $dayMinutes,
                'calories' => (int) round($dayCalories),
                'groups' => $uniqueGroups,
                'coach_tip' => $coachTip,
            ];

            $totalMinutes += $dayMinutes;
            $totalCalories += (int) round($dayCalories);
        }

        $dayCount = max(1, $workoutPlan->days->count());
        $planTotals = [
            'minutes' => $totalMinutes,
            'avg_minutes' => (int) round($totalMinutes / $dayCount),
            'calories' => $totalCalories,
        ];

        $progress = $enrollment
            ? DB::table('user_workout_plan_progress')
            ->where('user_workout_plan_id', $enrollment->id)
            ->first()
            : null;

        $completedDayNumbers = $enrollment
            ? $enrollment->completions()
            ->pluck('day_number')
            ->map(fn($number) => (int) $number)
            ->all()
            : [];

        return view('workout.plans.show', compact(
            'workoutPlan',
            'itemsByDay',
            'levels',
            'enrollment',
            'progress',
            'completedDayNumbers',
            'hasPremium',
            'dayStats',
            'planTotals'
        ));
    }

    public function start(Request $request, WorkoutPlan $workoutPlan): RedirectResponse
    {
        $created = DB::transaction(function () use ($request, $workoutPlan): bool {
            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($request->user()->id);

            $plan = WorkoutPlan::query()
                ->lockForUpdate()
                ->findOrFail($workoutPlan->id);

            $this->authorizePremium($user, $plan);

            $enrollments = $user->workoutEnrollments();

            if ($enrollments->where('workout_plan_id', $plan->id)->exists()) {
                return false;
            }

            abort_unless($plan->is_active, 404);
            abort_unless($plan->days()->exists(), 422, 'Giáo án chưa có buổi tập');

            $enrollments->create([
                'workout_plan_id' => $plan->id,
                'started_at' => today()->toDateString(),
                'status' => 'active',
            ]);

            return true;
        }, 3);

        return redirect()
            ->route('workout.plans.show', $workoutPlan)
            ->with('success', $created
                ? 'Đã bắt đầu giáo án'
                : 'Bạn đã bắt đầu giáo án này rồi');
    }

    public function completeDay(
        Request $request,
        WorkoutPlan $workoutPlan,
        int $dayNumber
    ): RedirectResponse {
        DB::transaction(function () use ($request, $workoutPlan, $dayNumber): void {
            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($request->user()->id);

            $plan = WorkoutPlan::query()
                ->lockForUpdate()
                ->findOrFail($workoutPlan->id);

            $this->authorizePremium($user, $plan);

            $enrollment = $user->workoutEnrollments()
                ->where('workout_plan_id', $plan->id)
                ->whereIn('status', ['active', 'completed'])
                ->lockForUpdate()
                ->firstOrFail();

            $plan->days()->where('day_number', $dayNumber)->firstOrFail();

            $enrollment->completions()->firstOrCreate(
                ['day_number' => $dayNumber],
                ['workout_plan_id' => $plan->id, 'completed_at' => now()]
            );

            $finished = DB::table('user_workout_plan_progress')
                ->where('user_workout_plan_id', $enrollment->id)
                ->whereColumn('completed_days', 'total_days')
                ->exists();

            if ($finished && $enrollment->status === 'active') {
                $enrollment->update(['status' => 'completed']);
            }
        }, 3);

        return redirect()
            ->route('workout.plans.show', $workoutPlan)
            ->with('success', 'Đã đánh dấu hoàn thành buổi tập.');
    }

    private function authorizePremium(User $user, WorkoutPlan $plan): void
    {
        if ($plan->is_premium && $user->role !== User::ROLE_COACH) {
            abort_unless(
                $user->subscriptions()->currentPremium()->exists(),
                403,
                'Bạn cần gói Premium còn hiệu lực để sử dụng giáo án này.'
            );
        }
    }

    /**
     * @param  list<string>  $groupNames
     */
    private function coachTipForDay(array $groupNames, string $level): string
    {
        $joined = mb_strtolower(implode(' ', $groupNames));

        if (str_contains($joined, 'yoga') || str_contains($joined, 'giãn cơ')) {
            return 'Tập chậm rãi kết hợp thở sâu bằng mũi; giữ mỗi tư thế giãn 25–30 giây ở ngưỡng căng êm, không ép đau khớp.';
        }

        if (str_contains($joined, 'cardio')) {
            return 'Khởi động động 5 phút trước khi vào nhịp; uống từng ngụm nước nhỏ giữa các hiệp và giãn cơ bắp chân 5 phút cuối buổi.';
        }

        if ($level === 'advanced') {
            return 'Thực hiện 1–2 hiệp khởi động mức tạ nhẹ; nghỉ 75–90 giây giữa các hiệp chính và giữ lưng thẳng tuyệt đối ở các bài phức hợp.';
        }

        return 'Khởi động kỹ khớp vai – hông 5 phút; ưu tiên biên độ chuẩn, nghỉ 60 giây giữa mỗi hiệp và thở ra dứt khoát ở pha gắng sức.';
    }
}
