<?php

namespace App\Http\Controllers\Nutrition;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMealLogRequest;
use App\Models\Food;
use App\Services\NutritionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use App\Http\Requests\UpdateMealLogRequest;
use App\Models\MealLog;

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

        // Lấy ngày người dùng chọn, mặc định là hôm nay.
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $date = $validated['date']
            ?? now('Asia/Ho_Chi_Minh')->toDateString();

        // Chỉ lấy nhật ký của người dùng đang đăng nhập trong ngày đã chọn.
        $mealLogs = $request->user()
            ->mealLogs()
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

        return view('nutrition.meal-logs.index', compact(
            'mealLogs',
            'date',
            'nutritionSummary'
        ));
    }


    /**
     * Hiển thị biểu mẫu ghi nhận bữa ăn.
     */
    public function create(): View
    {
        // Kiểm tra quyền tạo nhật ký.
        Gate::authorize('create', MealLog::class);
        // Chỉ lấy những thực phẩm đang được sử dụng.
        $foods = Food::where('is_active', true)
            ->orderBy('name')
            ->get();

        // Trả danh sách thực phẩm đến biểu mẫu.
        return view('nutrition.meal-logs.create', compact('foods'));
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

        // Tìm thực phẩm và kiểm tra thực phẩm vẫn đang hoạt động.
        $food = Food::where('is_active', true)
            ->findOrFail($data['food_id']);

        // Tính giá trị dinh dưỡng theo khẩu phần người dùng nhập.
        $nutritionData = $nutritionService->calculate(
            $food,
            (float) $data['quantity_g']
        );

        // Kết hợp ngày ăn, loại bữa ăn và dữ liệu dinh dưỡng.
        $mealLogData = array_merge([
            'log_date' => $data['log_date'],
            'meal_type' => $data['meal_type'],
        ], $nutritionData);

        // Lưu nhật ký gắn với tài khoản đang đăng nhập.
        $request->user()->mealLogs()->create($mealLogData);

        // Quay lại danh sách và thông báo thành công.
        return redirect()
            ->route('nutrition.meal-logs.index')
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
                $food = Food::where('is_active', true)->lockForUpdate()->find($data['food_id']);
                if ($food === null) {
                    throw ValidationException::withMessages([
                        'food_id' => 'Thực phẩm không tồn tại hoặc đã ngừng sử dụng.',
                    ]);
                }

                $changes += $nutritionService->calculate($food, (float) $data['quantity_g']);
            }

            $mealLog->update($changes);
        });

        // Quay lại danh sách và thông báo thành công.
        return redirect()
            ->route('nutrition.meal-logs.index')
            ->with('success', 'Cập nhật nhật ký ăn uống thành công.');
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
        $mealLog->delete();

        // Quay lại danh sách và thông báo thành công.
        return redirect()
            ->route('nutrition.meal-logs.index')
            ->with('success', 'Xóa nhật ký ăn uống thành công.');
    }
}
