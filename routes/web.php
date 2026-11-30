<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Health\HealthProfileController;
use App\Http\Controllers\Health\WeightLogController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('guest')->group(function (): void {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::view('/password/change', 'auth.change-password')->name('password.change');
    Route::put('/password/change', [AuthController::class, 'changePassword'])->name('password.change.update');

    Route::get('/health/profile', [HealthProfileController::class, 'edit'])->name('health.profile.edit');
    Route::put('/health/profile', [HealthProfileController::class, 'update'])->name('health.profile.update');
    Route::get('/health/weights', [WeightLogController::class, 'index'])->name('health.weights.index');
    Route::post('/health/weights', [WeightLogController::class, 'store'])->name('health.weights.store');
    Route::delete('/health/weights/{weightLog}', [WeightLogController::class, 'destroy'])->name('health.weights.destroy');
});
