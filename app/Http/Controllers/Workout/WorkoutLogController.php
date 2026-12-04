<?php

namespace App\Http\Controllers\Workout;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Http\Requests\Workout\StoreWorkoutLogRequest;
use App\Models\Exercise;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Http\Requests\Workout\UpdateWorkoutLogRequest;
use App\Models\WorkoutLog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class WorkoutLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'period' => ['nullable', 'in:day,week'],
        ]);

        $date = $filters['date'] ?? today()->toDateString();
        $period = $filters['period'] ?? 'day';

        $from = Carbon::parse($date);
        $to = $from->copy();

        if ($period === 'week') {
            $from->startOfWeek(Carbon::MONDAY);
            $to = $from->copy()->addDays(6);
        }

        $query = $request->user()->workoutLogs()
            ->where('log_date', '>=', $from->toDateString())
            ->where('log_date', '<', $to->copy()->addDay()->toDateString());

        $totals = (clone $query)->selectRaw('COALESCE(SUM(duration_minutes), 0) AS total_minutes, COALESCE(SUM(calories_burned), 0) AS total_calories')->first();

        $logs = $query->with('exercise')->orderByDesc('log_date')->orderByDesc('id')->paginate(10)->withQueryString();

        return view('workout.logs.index', compact('logs', 'totals', 'date', 'period', 'from', 'to'));
    }

    public function create(Request $request): View
    {
        $selectedExerciseId = $request->integer('exercise_id');
        $attributes = ['log_date' => today()->toDateString()];

        if ($selectedExerciseId > 0 && Exercise::query()->available()->whereKey($selectedExerciseId)->exists()) {
            $attributes['exercise_id'] = $selectedExerciseId;
        }

        foreach (['duration_minutes', 'sets', 'reps'] as $field) {
            $val = $request->integer($field);
            if ($val > 0) {
                $attributes[$field] = $val;
            }
        }

        return $this->form(new WorkoutLog($attributes), $this->safeReturnTo($request));
    }

    public function store(StoreWorkoutLogRequest $request): RedirectResponse
    {
        $workoutLog = $request->user()->workoutLogs()->make();

        return $this->saveLog($request, $workoutLog, 'Đã ghi buổi tập.');
    }

    public function edit(WorkoutLog $workoutLog): View
    {
        Gate::authorize('update', $workoutLog);

        return $this->form($workoutLog);
    }

    public function update(UpdateWorkoutLogRequest $request, WorkoutLog $workoutLog): RedirectResponse
    {
        return $this->saveLog($request, $workoutLog, 'Đã cập nhật buổi tập.');
    }

    public function destroy(WorkoutLog $workoutLog): RedirectResponse
    {
        Gate::authorize('delete', $workoutLog);

        $date = $workoutLog->log_date->toDateString();
        $workoutLog->delete();

        return redirect()->route('workout.logs.index', ['date' => $date])->with('success', 'Đã xóa buổi tập.');
    }

    private function form(WorkoutLog $workoutLog, ?string $returnTo = null): View
    {
        $query = Exercise::query()->available();

        if ($workoutLog->exists) {
            $query->orWhere('exercises.id', $workoutLog->exercise_id);
        }

        $exercises = $query->orderBy('name')->get(['id', 'name', 'calories_per_min']);
        $backUrl = $returnTo !== null
            ? url($returnTo)
            : route('workout.logs.index', ['date' => $workoutLog->log_date->toDateString()]);

        return view('workout.logs.form', compact('workoutLog', 'exercises', 'backUrl', 'returnTo'));
    }

    private function safeReturnTo(Request $request): ?string
    {
        $raw = $request->input('return_to') ?? old('return_to');

        if (! is_string($raw)) {
            return null;
        }

        $raw = trim($raw);

        if ($raw === '' || str_starts_with($raw, '//') || ! str_starts_with($raw, '/')) {
            return null;
        }

        if (preg_match('#^/[a-zA-Z0-9/_\-\?=&\#%]+$#', $raw) !== 1) {
            return null;
        }

        return $raw;
    }

    private function saveLog(FormRequest $request, WorkoutLog $workoutLog, string $message): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($workoutLog, $data): void {
            $log = $workoutLog->exists ? WorkoutLog::query()->lockForUpdate()->findOrFail($workoutLog->id) : $workoutLog;

            if ($log->exists && (string) $log->exercise_id === (string) $data['exercise_id'] && $log->duration_minutes > 0) {
                $rate = (float) $log->calories_burned / $log->duration_minutes;
            } else {
                $exercise = Exercise::query()->available()->lockForUpdate()->find($data['exercise_id']);

                if ($exercise === null) {
                    throw ValidationException::withMessages(['exercise_id' => 'Bài tập này hiện không còn mở để ghi nhật ký.']);
                }

                $rate = (float) $exercise->calories_per_min;
            }

            $calories = round($data['duration_minutes'] * $rate, 2);

            if ($calories > 999999.99) {
                throw ValidationException::withMessages(['duration_minutes' => 'Số phút quá lớn để lưu kết quả calo.']);
            }

            $data['calories_burned'] = $calories;
            $log->fill($data)->save();
        });

        return redirect()->route('workout.logs.index', ['date' => $data['log_date']])->with('success', $message);
    }
}
