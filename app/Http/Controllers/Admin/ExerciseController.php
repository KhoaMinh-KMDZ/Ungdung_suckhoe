<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Exercise;
use App\Models\MuscleGroup;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Http\Requests\Workout\StoreExerciseRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use App\Http\Requests\Workout\UpdateExerciseRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ExerciseController extends Controller
{
    public function index(Request $request): View
    {
        $difficulties = Exercise::DIFFICULTIES;

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'muscle_group_id' => ['nullable', 'integer', 'min:1'],
            'difficulty' => ['nullable', Rule::in(array_keys($difficulties))],
        ]);

        $search = trim($filters['q'] ?? '');
        $muscleGroupId = $filters['muscle_group_id'] ?? null;
        $difficulty = $filters['difficulty'] ?? null;

        $query = Exercise::query()->with('muscleGroup');

        if ($search !== '') {
            $query->where('name', 'like', '%' . $search . '%');
        }

        if ($muscleGroupId !== null) {
            $query->where('muscle_group_id', $muscleGroupId);
        }

        if ($difficulty !== null) {
            $query->where('difficulty', $difficulty);
        }

        $exercises = $query->orderBy('name')->paginate(10)->withQueryString();
        $groups = MuscleGroup::query()->orderBy('name')->get(['id', 'name']);

        return view('admin.exercises.index', compact('exercises', 'groups', 'difficulties', 'search', 'muscleGroupId', 'difficulty'));
    }

    public function create(): View
    {
        return $this->form(new Exercise(['difficulty' => 'beginner']));
    }

    public function store(StoreExerciseRequest $request): RedirectResponse
    {
        return $this->saveExercise($request, new Exercise(), 'Đã thêm bài tập.');
    }

    public function edit(Exercise $exercise): View
    {
        return $this->form($exercise);
    }

    public function update(UpdateExerciseRequest $request, Exercise $exercise): RedirectResponse
    {
        return $this->saveExercise($request, $exercise, 'Đã cập nhật bài tập.');
    }

    public function destroy(Exercise $exercise): RedirectResponse
    {
        $result = DB::transaction(function () use ($exercise) {
            $current = Exercise::query()->lockForUpdate()->findOrFail($exercise->id);

            $usedInLogs = Schema::hasTable('workout_logs') && DB::table('workout_logs')->where('exercise_id', $current->id)->exists();
            $usedInPlans = Schema::hasTable('workout_plan_items') && DB::table('workout_plan_items')->where('exercise_id', $current->id)->exists();

            if ($usedInLogs || $usedInPlans) {
                $current->update(['is_active' => false]);

                return ['message' => 'Bài tập đã được sử dụng nên đã được ẩn', 'image' => null];
            }

            $image = $current->image;
            $current->delete();

            return ['message' => 'Đã xóa bài tập.', 'image' => $image];
        });

        if ($result['image'] && str_starts_with($result['image'], 'workout/exercises/')) {
            Storage::disk('public')->delete($result['image']);
        }

        return redirect()->route('admin.exercises.index')->with('success', $result['message']);
    }


    private function form(Exercise $exercise): View
    {
        $groups = MuscleGroup::query()->orderBy('name')->get(['id', 'name']);
        $difficulties = Exercise::DIFFICULTIES;

        return view('admin.exercises.form', compact('exercise', 'groups', 'difficulties'));
    }

    private function saveExercise(FormRequest $request, Exercise $exercise, string $message): RedirectResponse
    {
        $data = $request->safe()->except('image');
        $image = $request->file('image');

        if ($image !== null) {
            $path = $image->store('workout/exercises', 'public');

            if ($path === false) {
                return back()->withInput()->withErrors(['image' => 'Không lưu được ảnh bài tập. Bạn thử chọn lại ảnh nhé.']);
            }

            $data['image'] = $path;
        }

        try {
            $oldImage = DB::transaction(function () use ($exercise, $data) {
                if ($exercise->exists) {
                    $exercise = Exercise::query()->lockForUpdate()->findOrFail($exercise->id);
                }

                $oldImage = $exercise->image;
                $exercise->fill($data)->save();

                return $oldImage;
            });
        } catch (\Throwable $exception) {
            if (isset($data['image'])) {
                Storage::disk('public')->delete($data['image']);
            }

            throw $exception;
        }

        if (isset($data['image']) && $oldImage && str_starts_with($oldImage, 'workout/exercises/')) {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()->route('admin.exercises.index')->with('success', $message);
    }
}
