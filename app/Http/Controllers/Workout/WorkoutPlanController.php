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

        $hasPremium = $user->subscriptions()->currentPremium()->exists();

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

        $workoutPlan->load(['coach:id,name', 'days', 'items.exercise:id,name']);

        $itemsByDay = $workoutPlan->items->groupBy('day_number');
        $levels = Exercise::DIFFICULTIES;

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
            'completedDayNumbers'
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
        if ($plan->is_premium) {
            abort_unless(
                $user->subscriptions()->currentPremium()->exists(),
                403,
                'Bạn cần gói Premium còn hiệu lực để sử dụng giáo án này.'
            );
        }
    }
}
