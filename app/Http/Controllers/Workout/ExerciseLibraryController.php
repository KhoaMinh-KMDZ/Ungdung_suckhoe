<?php

namespace App\Http\Controllers\Workout;

use App\Http\Controllers\Controller;
use App\Models\Exercise;
use App\Models\MuscleGroup;
use App\Models\User;
use App\Services\ExerciseGuideRepository;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExerciseLibraryController extends Controller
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

        $query = Exercise::query()->with('muscleGroup')->where('is_active', true);
        $query->whereHas('muscleGroup', fn ($group) => $group->where('is_active', true));

        if ($search !== '') {
            $query->where('name', 'like', '%' . $search . '%');
        }

        if ($muscleGroupId !== null) {
            $query->where('muscle_group_id', $muscleGroupId);
        }

        if ($difficulty !== null) {
            $query->where('difficulty', $difficulty);
        }

        $exercises = $query->orderBy('name')->paginate(12)->withQueryString();
        $groups = MuscleGroup::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('workout.exercises.index', compact('exercises', 'groups', 'difficulties', 'search', 'muscleGroupId', 'difficulty'));
    }

    public function show(Request $request, Exercise $exercise, ExerciseGuideRepository $guides): View
    {
        $exercise->load('muscleGroup');
        abort_unless($exercise->is_active && $exercise->muscleGroup?->is_active, 404);

        $difficulties = Exercise::DIFFICULTIES;
        $user = $request->user();
        $hasPremiumGuide = $user !== null && (
            $user->subscriptions()->currentPremium()->exists()
            || in_array($user->role, [User::ROLE_ADMIN, User::ROLE_COACH], true)
        );

        $guide = $guides->forExercise($exercise);

        $relatedExercises = Exercise::query()
            ->available()
            ->where('muscle_group_id', $exercise->muscle_group_id)
            ->whereKeyNot($exercise->id)
            ->orderBy('name')
            ->limit(3)
            ->get();

        return view('workout.exercises.show', compact(
            'exercise',
            'difficulties',
            'guide',
            'hasPremiumGuide',
            'relatedExercises'
        ));
    }
}