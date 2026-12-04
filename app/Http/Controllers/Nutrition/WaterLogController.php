<?php

namespace App\Http\Controllers\Nutrition;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWaterLogRequest;
use App\Http\Requests\UpdateWaterLogRequest;
use App\Models\WaterLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WaterLogController extends Controller
{
    /**
     * Hiển thị nhật ký uống nước và tổng lượng nước trong ngày.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', WaterLog::class);

        $user = $request->user();
        $today = today()->toDateString();
        $date = $this->selectedDate($request) ?? $today;
        $dayLogs = $user->waterLogs()->whereDate('log_date', $date);
        $dailyTotal = (int) (clone $dayLogs)->sum('amount_ml');
        $waterLogs = $dayLogs
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $waterGoal = (int) ($user->healthProfile?->water_goal_ml ?? 2000);
        $waterProgress = $waterGoal > 0 ? round(($dailyTotal / $waterGoal) * 100, 1) : null;

        return view('nutrition.water-logs.index', compact(
            'waterLogs',
            'today',
            'date',
            'dailyTotal',
            'waterGoal',
            'waterProgress',
        ));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', WaterLog::class);

        $today = today()->toDateString();
        $date = $this->selectedDate($request) ?? $today;

        return view('nutrition.water-logs.create', compact('today', 'date'));
    }

    /**
     * Lưu nhật ký uống nước.
     */
    public function store(StoreWaterLogRequest $request): RedirectResponse
    {
        Gate::authorize('create', WaterLog::class);

        $data = $request->validated();

        // Lưu nhật ký gắn với tài khoản đang đăng nhập.
        $request->user()->waterLogs()->create($data);

        // Quay lại danh sách và thông báo thành công.
        return redirect()
            ->route('nutrition.water-logs.index', ['date' => $data['log_date']])
            ->with('success', 'Ghi nhận lượng nước thành công.');
    }

    /**
     * Hiển thị biểu mẫu chỉnh sửa nhật ký uống nước.
     */
    public function edit(Request $request, string $id): View
    {
        // Chỉ tìm nhật ký thuộc người dùng đang đăng nhập.
        $waterLog = $request->user()
            ->waterLogs()
            ->findOrFail($id);

        Gate::authorize('update', $waterLog);

        return view('nutrition.water-logs.edit', compact('waterLog'));
    }

    /**
     * Cập nhật nhật ký uống nước.
     */
    public function update(
        UpdateWaterLogRequest $request,
        string $id
    ): RedirectResponse {
        // Chỉ tìm nhật ký thuộc người dùng đang đăng nhập.
        $waterLog = $request->user()
            ->waterLogs()
            ->findOrFail($id);

        Gate::authorize('update', $waterLog);

        $data = $request->validated();
        $waterLog->update($data);

        // Quay lại danh sách và thông báo thành công.
        return redirect()
            ->route('nutrition.water-logs.index', ['date' => $data['log_date']])
            ->with('success', 'Cập nhật nhật ký uống nước thành công.');
    }

    /**
     * Xóa nhật ký uống nước.
     */
    public function destroy(Request $request, string $id): RedirectResponse
    {
        // Chỉ tìm nhật ký thuộc tài khoản đang đăng nhập.
        $waterLog = $request->user()
            ->waterLogs()
            ->findOrFail($id);

        Gate::authorize('delete', $waterLog);

        $date = $waterLog->log_date->toDateString();
        $waterLog->delete();

        // Quay lại danh sách và thông báo thành công.
        return redirect()
            ->route('nutrition.water-logs.index', ['date' => $date])
            ->with('success', 'Xóa nhật ký uống nước thành công.');
    }

    private function selectedDate(Request $request): ?string
    {
        return $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:today'],
        ], [
            'date.*' => 'Vui lòng chọn một ngày hợp lệ, không nằm trong tương lai.',
        ])['date'] ?? null;
    }
}
