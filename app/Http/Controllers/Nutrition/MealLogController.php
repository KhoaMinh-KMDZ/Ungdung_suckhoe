<?php

namespace App\Http\Controllers\Nutrition;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMealLogRequest;
use App\Http\Requests\UpdateMealLogRequest;
use App\Models\Food;
use App\Models\MealLog;
use App\Services\NutritionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MealLogController extends Controller
{
    /**
     * Hiển thị nhật ký ăn uống và tổng hợp dinh dưỡng theo ngày.
     */
    public function index(
        Request $request,
        NutritionService $nutritionService
    ): View {
        // Kiểm tra quyền xem nhật ký.
        Gate::authorize('viewAny', MealLog::class);

        $date = $this->selectedDate($request);

        // Chỉ lấy nhật ký của người dùng đang đăng nhập trong ngày đã chọn.
        $mealLogs = $request->user()
            ->mealLogs()
            ->whereDate('log_date', $date)
            ->with('food')
            ->orderByDesc('log_date')
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        // Tổng hợp Calo và Macro theo từng bữa và cả ngày.
        $nutritionSummary = $nutritionService->summarizeDay(
            $request->user(),
            $date
        );

        $targetCalories = $request->user()->healthProfile?->calorieTargetForDisplay();

        return view('nutrition.meal-logs.index', compact(
            'mealLogs',
            'date',
            'nutritionSummary',
            'targetCalories',
        ));
    }

    /**
     * Hiển thị biểu mẫu ghi nhận bữa ăn.
     */
    public function create(Request $request): View
    {
        // Kiểm tra quyền tạo nhật ký.
        Gate::authorize('create', MealLog::class);
        // Chỉ lấy những thực phẩm đang được sử dụng.
        $foods = Food::where('is_active', true)
            ->orderBy('name')
            ->get();

        // Trả danh sách thực phẩm đến biểu mẫu.
        $date = $this->selectedDate($request);

        return view('nutrition.meal-logs.create', compact('foods', 'date'));
    }

    /**
     * Hiển thị biểu mẫu chỉnh sửa nhật ký ăn uống.
     */
    public function edit(string $id): View
    {
        // Tìm nhật ký cần chỉnh sửa.
        $mealLog = MealLog::with('food')->findOrFail($id);

        // Kiểm tra quyền chỉnh sửa nhật ký.
        Gate::authorize('update', $mealLog);

        $foods = Food::where('is_active', true)
            ->orWhere('id', $mealLog->food_id)
            ->orderBy('name')
            ->get();

        // Trả dữ liệu đến giao diện chỉnh sửa.
        return view('nutrition.meal-logs.edit', compact('mealLog', 'foods'));
    }

    /**
     * Lưu nhật ký ăn uống vào cơ sở dữ liệu.
     */
    public function store(
        StoreMealLogRequest $request,
        NutritionService $nutritionService
    ): RedirectResponse {
        // Kiểm tra quyền tạo nhật ký.
        Gate::authorize('create', MealLog::class);
        // Lấy dữ liệu đã được kiểm tra hợp lệ.
        $data = $request->validated();

        DB::transaction(function () use ($request, $data, $nutritionService): void {
            $food = $this->activeFoodForLog($data['food_id']);
            $snapshot = $this->portionSnapshot($nutritionService, $food, (float) $data['quantity_g']);

            $request->user()->mealLogs()->create([
                'log_date' => $data['log_date'],
                'meal_type' => $data['meal_type'],
            ] + $snapshot);
        }, 3);

        // Quay lại danh sách và thông báo thành công.
        return redirect()
            ->route('nutrition.meal-logs.index', ['date' => $data['log_date']])
            ->with('success', 'Ghi nhận bữa ăn thành công.');
    }

    /**
     * Cập nhật nhật ký ăn uống.
     */
    public function update(
        UpdateMealLogRequest $request,
        string $id,
        NutritionService $nutritionService
    ): RedirectResponse {
        $data = $request->validated();

        DB::transaction(function () use ($id, $data, $nutritionService): void {
            $mealLog = MealLog::query()->lockForUpdate()->findOrFail($id);
            Gate::authorize('update', $mealLog);

            $changes = [
                'log_date' => $data['log_date'],
                'meal_type' => $data['meal_type'],
            ];
            $samePortion = (int) $mealLog->food_id === (int) $data['food_id']
                && (float) $mealLog->quantity_g === (float) $data['quantity_g'];

            if (! $samePortion) {
                $food = $this->activeFoodForLog($data['food_id']);

                if ((int) $food->id === (int) $mealLog->food_id && $food->unit !== $mealLog->unit_at_log) {
                    throw ValidationException::withMessages([
                        'quantity_g' => 'Đơn vị của món đã đổi. Giữ khẩu phần cũ hoặc tạo bản ghi mới theo đơn vị mới.',
                    ]);
                }

                $changes += $this->portionSnapshot($nutritionService, $food, (float) $data['quantity_g']);
            }

            $mealLog->update($changes);
        }, 3);

        // Quay lại danh sách và thông báo thành công.
        return redirect()
            ->route('nutrition.meal-logs.index', ['date' => $data['log_date']])
            ->with('success', 'Cập nhật nhật ký ăn uống thành công.');
    }

    private function portionSnapshot(NutritionService $nutrition, Food $food, float $quantity): array
    {
        $portion = $nutrition->calculate($food, $quantity);

        // Giới hạn của các cột DECIMAL(8,2) và DECIMAL(7,2) trong meal_logs.
        if ($portion['calories'] > 999999.99 || max($portion['protein'], $portion['carb'], $portion['fat']) > 99999.99) {
            throw ValidationException::withMessages(['quantity_g' => 'Khẩu phần quá lớn để lưu giá trị dinh dưỡng.']);
        }

        return $portion;
    }

    /**
     * Xóa nhật ký ăn uống.
     */
    public function destroy(string $id): RedirectResponse
    {
        // Tìm nhật ký cần xóa.
        $mealLog = MealLog::findOrFail($id);

        // Kiểm tra quyền xóa nhật ký.
        Gate::authorize('delete', $mealLog);

        // Xóa nhật ký khỏi cơ sở dữ liệu.
        $date = $mealLog->log_date->toDateString();
        $mealLog->delete();

        // Quay lại danh sách và thông báo thành công.
        return redirect()
            ->route('nutrition.meal-logs.index', ['date' => $date])
            ->with('success', 'Xóa nhật ký ăn uống thành công.');
    }

    private function activeFoodForLog(int $id): Food
    {
        $food = Food::query()->where('is_active', true)->lockForUpdate()->find($id);

        if ($food === null) {
            throw ValidationException::withMessages([
                'food_id' => 'Thực phẩm không tồn tại hoặc đã ngừng sử dụng.',
            ]);
        }

        return $food;
    }

    private function selectedDate(Request $request): string
    {
        return $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:today'],
        ], [
            'date.*' => 'Vui lòng chọn một ngày hợp lệ, không nằm trong tương lai.',
        ])['date'] ?? today()->toDateString();
    }
}
