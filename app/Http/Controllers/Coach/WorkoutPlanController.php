<?php

namespace App\Http\Controllers\Coach;

use App\Http\Controllers\Controller;
use App\Models\Exercise;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use App\Http\Requests\Workout\StoreWorkoutPlanRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use App\Http\Requests\Workout\UpdateWorkoutPlanRequest;
use App\Models\WorkoutPlan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use App\Models\UserWorkoutPlan;




class WorkoutPlanController extends Controller
{
    public function index(Request $request): View
    {
        $plans = $request->user()->coachedWorkoutPlans()->withCount('days')->orderByDesc('id')->paginate(10);
        $levels = Exercise::DIFFICULTIES;

        return view('coach.workout-plans.index', compact('plans', 'levels'));
    }

    public function students(WorkoutPlan $workoutPlan): View
    {
        Gate::authorize('update', $workoutPlan);

        $students = UserWorkoutPlan::query()
            ->join(
                'user_workout_plan_progress as progress',
                'progress.user_workout_plan_id',
                '=',
                'user_workout_plans.id'
            )
            ->where('user_workout_plans.workout_plan_id', $workoutPlan->id)
            ->with('user:id,name')
            ->select([
                'user_workout_plans.*',
                'progress.completed_days',
                'progress.total_days',
                'progress.progress_percent',
            ])
            ->orderByDesc('user_workout_plans.started_at')
            ->orderByDesc('user_workout_plans.id')
            ->paginate(10);

        $statuses = [
            'active' => 'Đang tập',
            'completed' => 'Đã hoàn thành',
            'cancelled' => 'Đã hủy',
        ];

        return view('coach.workout-plans.students', compact(
            'workoutPlan',
            'students',
            'statuses'
        ));
    }

    public function create(): View
    {
        return $this->form(new WorkoutPlan(['level' => 'beginner', 'duration_weeks' => 4]));
    }

    public function store(StoreWorkoutPlanRequest $request): RedirectResponse
    {
        $plan = $request->user()->coachedWorkoutPlans()->make();

        return $this->savePlan($request, $plan, 'Đã tạo giáo án.');
    }

    public function edit(WorkoutPlan $workoutPlan): View
    {
        Gate::authorize('update', $workoutPlan);

        return $this->form($workoutPlan);
    }

    public function update(UpdateWorkoutPlanRequest $request, WorkoutPlan $workoutPlan): RedirectResponse
    {
        return $this->savePlan($request, $workoutPlan, 'Đã cập nhật giáo án.');
    }

    public function destroy(Request $request, WorkoutPlan $workoutPlan): RedirectResponse
    {
        $message = DB::transaction(function () use ($request, $workoutPlan): string {
            $plan = WorkoutPlan::query()
                ->where('coach_id', $request->user()->id)
                ->lockForUpdate()
                ->findOrFail($workoutPlan->id);

            $hasStudents = DB::table('user_workout_plans')
                ->where('workout_plan_id', $plan->id)
                ->exists();

            if ($hasStudents) {
                $plan->is_active = false;
                $plan->save();

                return 'Đã ẩn giáo án và giữ lại lịch tập của học viên.';
            }

            $plan->delete();

            return 'Đã xóa giáo án.';
        }, 3);

        return redirect()
            ->route('coach.workout-plans.index')
            ->with('success', $message);
    }

    private function form(WorkoutPlan $plan): View
    {
        $levels = Exercise::DIFFICULTIES;
        $scheduleLocked = $this->hasEnrollments($plan);

        $itemsByDay = $plan->items->groupBy('day_number');
        $initialDays = $plan->days->map(function ($day) use ($itemsByDay): array {
            $items = $itemsByDay->get($day->day_number, collect());
            $fields = ['exercise_id', 'sets', 'reps', 'duration_minutes'];

            return ['items' => $items->map(fn($item) => $item->only($fields))->values()->all()];
        })->values()->all();

        if ($initialDays === []) {
            $initialDays = [['items' => [[]]]];
        }

        $currentExerciseIds = $plan->items->pluck('exercise_id')->unique()->values()->all();
        $exercises = $this->exercisesForSchedule($currentExerciseIds)->orderBy('name')->get(['id', 'name']);

        return view('coach.workout-plans.form', compact('plan', 'levels', 'exercises', 'initialDays', 'scheduleLocked'));
    }

    private function savePlan(FormRequest $request, WorkoutPlan $plan, string $message): RedirectResponse
    {
        $data = $request->safe()->except(['days', 'cover_image']);
        $days = $request->validated('days');
        $cover = $request->file('cover_image');

        if ($cover !== null) {
            $path = $cover->store('workout/plan-covers', 'public');

            if ($path === false) {
                return back()->withInput()->withErrors([
                    'cover_image' => 'Không lưu được ảnh bìa. Bạn thử chọn lại ảnh nhé.',
                ]);
            }

            $data['cover_image'] = $path;
        }

        try {
            $oldCover = DB::transaction(function () use ($plan, $data, $days) {
                if ($plan->exists) {
                    $plan = WorkoutPlan::query()->lockForUpdate()->findOrFail($plan->id);
                }

                if ($this->hasEnrollments($plan)) {
                    if ($days !== null || (int) $data['duration_weeks'] !== (int) $plan->duration_weeks) {
                        throw ValidationException::withMessages([
                            'days' => 'Giáo án đã có học viên. Lịch tập và số tuần được giữ nguyên.',
                        ]);
                    }

                    if (isset($data['is_premium']) && (bool) $data['is_premium'] !== (bool) $plan->is_premium) {
                        throw ValidationException::withMessages([
                            'is_premium' => 'Giáo án đã có học viên nên loại giáo án đã được khóa.',
                        ]);
                    }
                }

                $oldCover = $plan->cover_image;
                $plan->fill($data)->save();

                if ($days !== null) {
                    $this->replaceSchedule($plan, $days);
                }

                return $oldCover;
            });
        } catch (\Throwable $exception) {
            if (isset($data['cover_image'])) {
                Storage::disk('public')->delete($data['cover_image']);
            }

            throw $exception;
        }

        if (isset($data['cover_image']) && $oldCover && str_starts_with($oldCover, 'workout/plan-covers/')) {
            Storage::disk('public')->delete($oldCover);
        }

        return redirect()->route('coach.workout-plans.index')->with('success', $message);
    }

    private function replaceSchedule(WorkoutPlan $plan, array $days): void
    {
        $exerciseIds = collect($days)->pluck('items')->flatten(1)->pluck('exercise_id')->map(fn($id) => (int) $id)->unique()->values()->all();
        $currentExerciseIds = $plan->items()->pluck('exercise_id')->all();
        $availableIds = $this->exercisesForSchedule($currentExerciseIds)->whereKey($exerciseIds)->orderBy('id')->lockForUpdate()->pluck('id');

        if ($availableIds->count() !== count($exerciseIds)) {
            throw ValidationException::withMessages(['days' => 'Có bài tập đã bị ẩn hoặc không còn tồn tại. Hãy chọn lại bài tập.']);
        }

        $plan->days()->delete();

        foreach (array_values($days) as $dayIndex => $day) {
            $dayNumber = $dayIndex + 1;
            $plan->days()->create(['day_number' => $dayNumber]);

            foreach (array_values($day['items']) as $itemIndex => $item) {
                $plan->items()->create([
                    'day_number' => $dayNumber,
                    'exercise_id' => $item['exercise_id'],
                    'sets' => $item['sets'] ?? null,
                    'reps' => $item['reps'] ?? null,
                    'duration_minutes' => $item['duration_minutes'] ?? null,
                    'sort_order' => $itemIndex + 1,
                ]);
            }
        }
    }

    private function exercisesForSchedule(array $currentExerciseIds): \Illuminate\Database\Eloquent\Builder
    {
        return Exercise::query()->where(fn($query) => $query->available()->orWhereIn('exercises.id', $currentExerciseIds));
    }

    private function hasEnrollments(WorkoutPlan $plan): bool
    {
        return $plan->exists && Schema::hasTable('user_workout_plans') && DB::table('user_workout_plans')->where('workout_plan_id', $plan->id)->exists();
    }
}
