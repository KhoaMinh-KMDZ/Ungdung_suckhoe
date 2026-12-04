<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserDashboardController extends Controller
{
    /**
     * Hiển thị tổng quan sức khỏe và dinh dưỡng hằng ngày.
     */
    public function index(Request $request): View
    {
        // Lấy người dùng đang đăng nhập.
        $user = $request->user();

        // Xác định ngày hiện tại theo múi giờ Việt Nam.
        $today = now('Asia/Ho_Chi_Minh')->toDateString();

        // Tổng hợp Calo và các chất dinh dưỡng trong ngày.
        $nutritionTotals = $user->mealLogs()
            ->where('log_date', $today)
            ->selectRaw('
                COALESCE(SUM(calories), 0) AS calories,
                COALESCE(SUM(protein), 0) AS protein,
                COALESCE(SUM(carb), 0) AS carb,
                COALESCE(SUM(fat), 0) AS fat
            ')
            ->first();

        // Lấy danh sách bữa ăn trong ngày.
        $todayMeals = $user->mealLogs()
            ->with('food')
            ->where('log_date', $today)
            ->orderBy('created_at')
            ->get();

        // Lấy hồ sơ sức khỏe của người dùng.
        $healthProfile = $user->healthProfile;

        // Tính tổng lượng nước đã uống trong ngày.
        $todayWaterTotal = (int) $user->waterLogs()
            ->where('log_date', $today)
            ->sum('amount_ml');

        // Lấy mục tiêu uống nước từ hồ sơ sức khỏe.
        $waterGoal = (int) ($healthProfile?->water_goal_ml ?? 2000);

        // Tính tỷ lệ hoàn thành mục tiêu uống nước.
        $waterProgress = $waterGoal !== null && (int) $waterGoal > 0
            ? round(
                ($todayWaterTotal / (int) $waterGoal) * 100,
                1
            )
            : null;

        // Lấy lần ghi nhận cân nặng gần nhất.
        $latestWeight = $user->weightLogs()
            ->orderByDesc('log_date')
            ->first();

        // Chuẩn bị danh sách 7 ngày gần nhất, tính cả hôm nay.
        $chartEndDate = now('Asia/Ho_Chi_Minh')->startOfDay();

        $chartDates = collect(range(6, 0))
            ->map(fn($daysAgo) => $chartEndDate->copy()
                ->subDays($daysAgo)
                ->toDateString());

        // Lấy cân nặng theo từng ngày của người dùng.
        $weightByDate = $user->weightLogs()
            ->whereBetween('log_date', [
                $chartDates->first(),
                $chartDates->last(),
            ])
            ->pluck('weight_kg', 'log_date');

        // Tổng hợp Calo nạp theo từng ngày.
        $caloriesByDate = $user->mealLogs()
            ->whereBetween('log_date', [
                $chartDates->first(),
                $chartDates->last(),
            ])
            ->selectRaw('log_date, COALESCE(SUM(calories), 0) AS total')
            ->groupBy('log_date')
            ->pluck('total', 'log_date');

        // Tổng hợp lượng nước uống theo từng ngày.
        $waterByDate = $user->waterLogs()
            ->whereBetween('log_date', [
                $chartDates->first(),
                $chartDates->last(),
            ])
            ->selectRaw('log_date, COALESCE(SUM(amount_ml), 0) AS total')
            ->groupBy('log_date')
            ->pluck('total', 'log_date');

        // Nhãn ngày hiển thị trên biểu đồ.
        $chartLabels = $chartDates
            ->map(fn($date) => \Carbon\Carbon::parse($date)->format('d/m'))
            ->values()
            ->all();

        // Dữ liệu biểu đồ cân nặng.
        // Ngày chưa ghi nhận cân nặng sẽ có giá trị null.
        $weightChartData = $chartDates
            ->map(fn($date) => isset($weightByDate[$date])
                ? (float) $weightByDate[$date]
                : null)
            ->values()
            ->all();

        // Dữ liệu biểu đồ Calo nạp.
        $calorieChartData = $chartDates
            ->map(fn($date) => (float) ($caloriesByDate[$date] ?? 0))
            ->values()
            ->all();

        // Dữ liệu biểu đồ lượng nước.
        $waterChartData = $chartDates
            ->map(fn($date) => (int) ($waterByDate[$date] ?? 0))
            ->values()
            ->all();


        $caloriesBurnedToday = (float) $user->workoutLogs()
            ->where('log_date', '>=', $today)
            ->where('log_date', '<', $chartEndDate->copy()->addDay()->toDateString())
            ->sum('calories_burned');

        // Lấy mục tiêu Calo từ hồ sơ sức khỏe.
        $targetCalories = $healthProfile?->target_calories;

        // Tính tỷ lệ hoàn thành mục tiêu Calo.
        $calorieProgress = $targetCalories !== null && (float) $targetCalories > 0
            ? round(
                ((float) $nutritionTotals->calories / (float) $targetCalories) * 100,
                1
            )
            : null;

        // Trả dữ liệu đến giao diện Dashboard.
        return view('dashboard.index', compact(
            'today',
            'nutritionTotals',
            'todayMeals',
            'healthProfile',
            'latestWeight',
            'targetCalories',
            'calorieProgress',
            'caloriesBurnedToday',
            'todayWaterTotal',
            'waterGoal',
            'waterProgress',
            'chartLabels',
            'weightChartData',
            'calorieChartData',
            'waterChartData',
        ));
    }
}
