<?php

use App\Http\Controllers\Admin\ExerciseController;
use App\Http\Controllers\Admin\MuscleGroupController;
use App\Http\Controllers\Workout\ExerciseLibraryController;
use App\Http\Controllers\Workout\WorkoutLogController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Coach\WorkoutPlanController;
use App\Http\Controllers\Workout\WorkoutPlanController as UserWorkoutPlanController;
use App\Http\Controllers\Membership\MembershipController;
use App\Http\Controllers\Admin\MembershipPlanController;
// Phan Thái Toàn — tập luyện, giáo án và hội viên.
// File được nạp trong nhóm web. Khu vực admin.* dùng auth + role:admin.
// Khu vực coach.* dùng auth + role:coach. Thư viện bài tập mở cho khách, các route khác dùng auth.
// GET theo hợp đồng giao diện:
// workout.exercises.index
// workout.logs.index
// workout.plans.index
// admin.muscle-groups.index
// admin.exercises.index
// coach.workout-plans.index
// coach.workout-plans.create
// membership.index
// admin.membership-plans.index

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function (): void {
    Route::get('/muscle-groups', [MuscleGroupController::class, 'index'])->name('muscle-groups.index');
    Route::get('/muscle-groups/create', [MuscleGroupController::class, 'create'])->name('muscle-groups.create');
    Route::post('/muscle-groups', [MuscleGroupController::class, 'store'])->name('muscle-groups.store');
    Route::get('/muscle-groups/{muscleGroup}/edit', [MuscleGroupController::class, 'edit'])->name('muscle-groups.edit');
    Route::put('/muscle-groups/{muscleGroup}', [MuscleGroupController::class, 'update'])->name('muscle-groups.update');
    Route::delete('/muscle-groups/{muscleGroup}', [MuscleGroupController::class, 'destroy'])->name('muscle-groups.destroy');

    Route::get('/exercises', [ExerciseController::class, 'index'])->name('exercises.index');
    Route::get('/exercises/create', [ExerciseController::class, 'create'])->name('exercises.create');
    Route::post('/exercises', [ExerciseController::class, 'store'])->name('exercises.store');
    Route::get('/exercises/{exercise}/edit', [ExerciseController::class, 'edit'])->name('exercises.edit');
    Route::put('/exercises/{exercise}', [ExerciseController::class, 'update'])->name('exercises.update');
    Route::delete('/exercises/{exercise}', [ExerciseController::class, 'destroy'])->name('exercises.destroy');

    Route::resource('membership-plans', MembershipPlanController::class)
    ->except(['show'])
    ->parameters(['membership-plans' => 'membershipPlan']);
});

Route::get('/workout/exercises', [ExerciseLibraryController::class, 'index'])->name('workout.exercises.index');
Route::get('/workout/exercises/{exercise}', [ExerciseLibraryController::class, 'show'])
    ->whereNumber('exercise')
    ->name('workout.exercises.show');

Route::prefix('workout')->name('workout.')->middleware('auth')->group(function (): void {
    Route::get('/logs', [WorkoutLogController::class, 'index'])->name('logs.index');
    Route::get('/logs/create', [WorkoutLogController::class, 'create'])->name('logs.create');
    Route::post('/logs', [WorkoutLogController::class, 'store'])->name('logs.store');
    Route::get('/logs/{workoutLog}/edit', [WorkoutLogController::class, 'edit'])->name('logs.edit');
    Route::put('/logs/{workoutLog}', [WorkoutLogController::class, 'update'])->name('logs.update');
    Route::delete('/logs/{workoutLog}', [WorkoutLogController::class, 'destroy'])->name('logs.destroy');
    Route::get('/plans', [UserWorkoutPlanController::class, 'index'])
        ->name('plans.index');
    Route::get('/plans/{workoutPlan}', [UserWorkoutPlanController::class, 'show'])
        ->whereNumber('workoutPlan')
        ->name('plans.show');
    Route::post('/plans/{workoutPlan}/start', [UserWorkoutPlanController::class, 'start'])
        ->whereNumber('workoutPlan')
        ->name('plans.start');
    Route::post('/plans/{workoutPlan}/days/{dayNumber}/complete', [
        UserWorkoutPlanController::class,'completeDay',])->whereNumber(['workoutPlan', 'dayNumber'])->name('plans.days.complete');
});

Route::prefix('coach')->name('coach.')->middleware(['auth', 'role:coach'])->group(function (): void {
    Route::get('/workout-plans', [WorkoutPlanController::class, 'index'])->name('workout-plans.index');
    Route::get('/workout-plans/create', [WorkoutPlanController::class, 'create'])->name('workout-plans.create');
    Route::post('/workout-plans', [WorkoutPlanController::class, 'store'])->name('workout-plans.store');
    Route::get('/workout-plans/{workoutPlan}/edit', [WorkoutPlanController::class, 'edit'])->name('workout-plans.edit');
    Route::put('/workout-plans/{workoutPlan}', [WorkoutPlanController::class, 'update'])->name('workout-plans.update');
    Route::delete('/workout-plans/{workoutPlan}', [WorkoutPlanController::class, 'destroy',])->name('workout-plans.destroy');
    Route::get('/workout-plans/{workoutPlan}/students', [WorkoutPlanController::class, 'students'])
    ->whereNumber('workoutPlan')
    ->name('workout-plans.students');
});

Route::get('/membership', [MembershipController::class, 'index'])
    ->middleware('auth')
    ->name('membership.index');
Route::post('/membership/{membershipPlan}/activate', [MembershipController::class, 'activate'])
    ->whereNumber('membershipPlan')
    ->middleware('auth')
    ->name('membership.activate');
Route::post('/membership/switch-free', [MembershipController::class, 'switchToFree'])
    ->middleware('auth')
    ->name('membership.switch-free');