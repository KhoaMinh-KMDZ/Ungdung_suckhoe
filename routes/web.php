<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Health\HealthProfileController;
use App\Http\Controllers\Health\WeightLogController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\User\UserDashboardController;

// Trang chủ và xác thực khách (Khoa).
Route::view('/', 'welcome')->name('home');

Route::middleware('guest')->group(function (): void {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
});

// Phiên đăng nhập, hồ sơ và cân nặng (Khoa).
Route::middleware('auth')->group(function (): void {
    // Dashboard tổng quan dành cho người dùng đã đăng nhập.
    Route::get('/dashboard', [UserDashboardController::class, 'index'])
        ->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::view('/password/change', 'auth.change-password')->name('password.change');
    Route::put('/password/change', [AuthController::class, 'changePassword'])->name('password.change.update');

    Route::get('/health/profile', [HealthProfileController::class, 'edit'])->name('health.profile.edit');
    Route::put('/health/profile', [HealthProfileController::class, 'update'])->name('health.profile.update');
    Route::get('/health/weights', [WeightLogController::class, 'index'])->name('health.weights.index');
    Route::post('/health/weights', [WeightLogController::class, 'store'])->name('health.weights.store');
    Route::delete('/health/weights/{weightLog}', [WeightLogController::class, 'destroy'])->name('health.weights.destroy');
});

// Dashboard và tài khoản (Khoa).
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function (): void {
    Route::get('/', AdminDashboardController::class)->name('dashboard');
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::patch('/users/{user}/toggle-status', [AdminUserController::class, 'toggleStatus'])->name('users.toggle-status');
    Route::patch('/users/{user}/toggle-role', [AdminUserController::class, 'toggleRole'])->name('users.toggle-role');
});

// Route của từng thành viên dùng chung nhóm web.
require __DIR__.'/workout.php';
require __DIR__.'/nutrition.php';
