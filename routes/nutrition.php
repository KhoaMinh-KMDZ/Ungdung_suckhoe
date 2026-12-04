<?php

use App\Http\Controllers\Admin\FoodController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Nutrition\MealLogController;
use App\Http\Controllers\Nutrition\WaterLogController;

use App\Http\Controllers\User\UserDashboardController;

Route::get('/dashboard', [UserDashboardController::class, 'index'])->middleware('auth')->name('dashboard');

// Các chức năng quản lý thực phẩm dành cho Admin.
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin'])
    ->group(function (): void {
        Route::get('/foods', [FoodController::class, 'index'])
            ->name('foods.index');
        // Hiển thị biểu mẫu thêm thực phẩm.
        Route::get('/foods/create', [FoodController::class, 'create'])
            ->name('foods.create');
        Route::post('/foods', [FoodController::class, 'store'])
            ->name('foods.store');
        // Hiển thị biểu mẫu chỉnh sửa thực phẩm.
        Route::get('/foods/{food}/edit', [FoodController::class, 'edit'])
            ->name('foods.edit');
        // Cập nhật thông tin thực phẩm.
        Route::put('/foods/{food}', [FoodController::class, 'update'])
            ->name('foods.update');
        // Ngừng sử dụng thực phẩm.
        Route::delete('/foods/{food}', [FoodController::class, 'destroy'])
            ->name('foods.destroy');
    });
// Các chức năng nhật ký ăn uống dành cho người dùng đã đăng nhập.
Route::prefix('nutrition')
    ->name('nutrition.')
    ->middleware('auth')
    ->group(function (): void {

        // Hiển thị danh sách nhật ký ăn uống.
        Route::get('/meal-logs', [MealLogController::class, 'index'])
            ->name('meal-logs.index');

        // Hiển thị biểu mẫu ghi nhận bữa ăn.
        Route::get('/meal-logs/create', [MealLogController::class, 'create'])
            ->name('meal-logs.create');

        // Lưu nhật ký ăn uống.
        Route::post('/meal-logs', [MealLogController::class, 'store'])
            ->name('meal-logs.store');

        // Hiển thị biểu mẫu chỉnh sửa nhật ký ăn uống.
        Route::get('/meal-logs/{id}/edit', [MealLogController::class, 'edit'])
            ->name('meal-logs.edit');

        // Cập nhật nhật ký ăn uống.
        Route::put('/meal-logs/{id}', [MealLogController::class, 'update'])
            ->name('meal-logs.update');

        // Xóa nhật ký ăn uống.
        Route::delete('/meal-logs/{id}', [MealLogController::class, 'destroy'])
            ->name('meal-logs.destroy');

        // Hiển thị danh sách nhật ký uống nước.
        Route::get('/water-logs', [WaterLogController::class, 'index'])
            ->name('water-logs.index');

        // Hiển thị biểu mẫu ghi nhận lượng nước.
        Route::get('/water-logs/create', [WaterLogController::class, 'create'])
            ->name('water-logs.create');

        // Lưu nhật ký uống nước.
        Route::post('/water-logs', [WaterLogController::class, 'store'])
            ->name('water-logs.store');

        // Hiển thị biểu mẫu chỉnh sửa nhật ký uống nước.
        Route::get('/water-logs/{id}/edit', [WaterLogController::class, 'edit'])
            ->name('water-logs.edit');

        // Cập nhật nhật ký uống nước.
        Route::put('/water-logs/{id}', [WaterLogController::class, 'update'])
            ->name('water-logs.update');

        // Xóa nhật ký uống nước.
        Route::delete('/water-logs/{id}', [WaterLogController::class, 'destroy'])
            ->name('water-logs.destroy');
    });

require __DIR__.'/articles.php';
