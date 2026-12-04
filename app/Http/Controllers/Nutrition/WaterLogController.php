<?php

namespace App\Http\Controllers\Nutrition;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWaterLogRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Http\Requests\UpdateWaterLogRequest;
use App\Models\WaterLog;

class WaterLogController extends Controller
{
    /**
     * Hiển thị nhật ký uống nước và tổng lượng nước trong ngày.
     */
    public function index(Request $request): View
    {
        // Lấy người dùng đang đăng nhập.
        $user = $request->user();

        // Xác định ngày hiện tại theo múi giờ Việt Nam.
        $today = now('Asia/Ho_Chi_Minh')->toDateString();

        // Lấy danh sách nhật ký uống nước của người dùng.
        $waterLogs = $user->waterLogs()
            ->orderByDesc('log_date')
            ->orderByDesc('created_at')
            ->paginate(10);

        // Tính tổng lượng nước đã uống trong ngày.
        $todayTotal = (int) $user->waterLogs()
            ->where('log_date', $today)
            ->sum('amount_ml');

        // Lấy mục tiêu uống nước từ hồ sơ sức khỏe.
        $waterGoal = (int) ($user->healthProfile?->water_goal_ml ?? 2000);

        // Tính tỷ lệ hoàn thành mục tiêu uống nước.
        $waterProgress = $waterGoal !== null && (int) $waterGoal > 0
            ? round(($todayTotal / (int) $waterGoal) * 100, 1)
            : null;

        // Trả dữ liệu đến giao diện.
        return view('nutrition.water-logs.index', compact(
            'waterLogs',
            'today',
            'todayTotal',
            'waterGoal',
            'waterProgress'
        ));
    }

    /**
     * Hiển thị biểu mẫu ghi nhận lượng nước.
     */
    public function create(): View
    {
        // Lấy ngày hiện tại theo múi giờ Việt Nam.
        $today = now('Asia/Ho_Chi_Minh')->toDateString();

        return view('nutrition.water-logs.create', compact('today'));
    }

    /**
     * Lưu nhật ký uống nước.
     */
    public function store(StoreWaterLogRequest $request): RedirectResponse
    {
        // Lấy dữ liệu đã được kiểm tra hợp lệ.
        $data = $request->validated();

        // Lưu nhật ký gắn với tài khoản đang đăng nhập.
        $request->user()->waterLogs()->create($data);

        // Quay lại danh sách và thông báo thành công.
        return redirect()
            ->route('nutrition.water-logs.index')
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

        // Trả dữ liệu đến giao diện chỉnh sửa.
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

        // Cập nhật dữ liệu đã được kiểm tra hợp lệ.
        $waterLog->update($request->validated());

        // Quay lại danh sách và thông báo thành công.
        return redirect()
            ->route('nutrition.water-logs.index')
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

        // Xóa nhật ký.
        $waterLog->delete();

        // Quay lại danh sách và thông báo thành công.
        return redirect()
            ->route('nutrition.water-logs.index')
            ->with('success', 'Xóa nhật ký uống nước thành công.');
    }
}
