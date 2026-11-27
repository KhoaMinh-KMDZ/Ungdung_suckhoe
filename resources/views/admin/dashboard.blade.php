@extends('layouts.admin')

@section('title', 'Dashboard Admin – FitTrack')
@section('page_title', 'Dashboard Admin')

@section('topbar_actions')
    @if (\Illuminate\Support\Facades\Route::has('admin.users.index'))
        <a href="{{ route('admin.users.index') }}" class="btn btn-ft-primary btn-sm">
            <i class="bi bi-people me-1" aria-hidden="true"></i>Quản lý tài khoản
        </a>
    @endif
@endsection

@section('content')
@php
    $stats = $stats ?? [];
    $totalUsers = array_key_exists('total_users', $stats) ? $stats['total_users'] : null;
    $totalCoaches = array_key_exists('total_coaches', $stats) ? $stats['total_coaches'] : null;
    $totalWorkoutLogs = array_key_exists('total_workout_logs', $stats) ? $stats['total_workout_logs'] : null;
    $showPremium = !empty($premiumEnabled) && array_key_exists('active_premium', $stats) && $stats['active_premium'] !== null;
    $recentUsers = $recentUsers ?? collect();

    $colClass = $showPremium ? 'col-12 col-sm-6 col-xl-3' : 'col-12 col-md-4';
    $hasUsersRoute = \Illuminate\Support\Facades\Route::has('admin.users.index');
    $usersRoute = $hasUsersRoute ? route('admin.users.index') : '#';
@endphp

{{-- =====================================================================
     THẺ THỐNG KÊ TỔNG QUAN (HIỂN THỊ DỮ LIỆU LARAVEL / "CHƯA CÓ DỮ LIỆU")
     ===================================================================== --}}
<div class="row g-3 mb-4">
    <div class="{{ $colClass }}">
        <x-stat-card
            label="Tổng số User"
            :value="$totalUsers !== null ? number_format((int) $totalUsers, 0, ',', '.') : null"
            :unit="$totalUsers !== null ? 'tài khoản' : null"
            hint="Người tập đăng ký trên hệ thống"
            icon="bi-people"
            tone="success"
        />
    </div>

    <div class="{{ $colClass }}">
        <x-stat-card
            label="Số Coach"
            :value="$totalCoaches !== null ? number_format((int) $totalCoaches, 0, ',', '.') : null"
            :unit="$totalCoaches !== null ? 'huấn luyện viên' : null"
            hint="Tài khoản có quyền tạo giáo án"
            icon="bi-award"
            tone="teal"
        />
    </div>

    <div class="{{ $colClass }}">
        <x-stat-card
            label="Số lượt ghi bài tập"
            :value="$totalWorkoutLogs !== null ? number_format((int) $totalWorkoutLogs, 0, ',', '.') : null"
            :unit="$totalWorkoutLogs !== null ? 'lượt ghi bài tập' : null"
            hint="Tổng lượt ghi nhận từ nhật ký tập"
            icon="bi-journal-check"
            tone="warning"
        />
    </div>

    @if ($showPremium)
        <div class="{{ $colClass }}">
            <x-stat-card
                label="Gói Premium đang hoạt động"
                :value="number_format((int) $stats['active_premium'], 0, ',', '.')"
                unit="gói"
                hint="Hội viên còn hạn trong kỳ hiện tại"
                icon="bi-stars"
                tone="success"
            />
        </div>
    @endif
</div>

<div class="row g-4">
    {{-- Lối tắt quản trị --}}
    <div class="col-lg-5">
        <div class="ft-card p-3 p-sm-4 h-100 d-flex flex-column justify-content-between">
            <div>
                <h2 class="h6 fw-bold mb-1">Lối tắt quản trị</h2>
                <p class="small text-muted mb-3">
                    Quản lý tài khoản và danh mục dữ liệu chuẩn của toàn hệ thống.
                </p>

                <div class="d-grid gap-2">
                    @if ($hasUsersRoute)
                        <a href="{{ $usersRoute }}" class="btn btn-ft-primary text-start d-flex align-items-center justify-content-between gap-2 py-2.5 px-3">
                            <span class="ft-text-wrap">
                                <i class="bi bi-people me-2" aria-hidden="true"></i>Quản lý tài khoản
                            </span>
                            <i class="bi bi-arrow-right flex-shrink-0" aria-hidden="true"></i>
                        </a>
                    @else
                        <div class="p-2.5 px-3 rounded-3 border small text-muted d-flex align-items-center justify-content-between gap-2" style="background: var(--ft-surface);">
                            <span><i class="bi bi-people me-2" aria-hidden="true"></i>Quản lý tài khoản</span>
                            <span class="ft-role-pill ft-badge-warning py-0 px-2">Chờ tích hợp</span>
                        </div>
                    @endif

                    @if (\Illuminate\Support\Facades\Route::has('admin.exercises.index'))
                        <a href="{{ route('admin.exercises.index') }}" class="btn btn-ft-outline text-start d-flex align-items-center justify-content-between gap-2 py-2 px-3">
                            <span><i class="bi bi-activity me-2" aria-hidden="true"></i>Thư viện bài tập</span>
                            <i class="bi bi-chevron-right flex-shrink-0" aria-hidden="true"></i>
                        </a>
                    @else
                        <div class="p-2.5 px-3 rounded-3 border small text-muted d-flex align-items-center justify-content-between gap-2" style="background: var(--ft-surface);">
                            <span class="ft-text-wrap"><i class="bi bi-activity me-2" aria-hidden="true"></i>Thư viện bài tập &amp; nhóm cơ</span>
                            <span class="ft-role-pill ft-badge-neutral py-0 px-2">Chờ tích hợp</span>
                        </div>
                    @endif

                    @if (\Illuminate\Support\Facades\Route::has('admin.foods.index'))
                        <a href="{{ route('admin.foods.index') }}" class="btn btn-ft-outline text-start d-flex align-items-center justify-content-between gap-2 py-2 px-3">
                            <span><i class="bi bi-basket2 me-2" aria-hidden="true"></i>Thư viện thực phẩm</span>
                            <i class="bi bi-chevron-right flex-shrink-0" aria-hidden="true"></i>
                        </a>
                    @else
                        <div class="p-2.5 px-3 rounded-3 border small text-muted d-flex align-items-center justify-content-between gap-2" style="background: var(--ft-surface);">
                            <span class="ft-text-wrap"><i class="bi bi-basket2 me-2" aria-hidden="true"></i>Thư viện thực phẩm</span>
                            <span class="ft-role-pill ft-badge-neutral py-0 px-2">Chờ tích hợp</span>
                        </div>
                    @endif
                </div>
            </div>

            <div class="mt-4 pt-3 border-top small text-muted d-flex align-items-start gap-2">
                <i class="bi bi-shield-lock text-success mt-1 flex-shrink-0" aria-hidden="true"></i>
                <span class="ft-text-wrap">
                    <strong>Nguyên tắc riêng tư:</strong> Khu vực Admin chỉ hiển thị số liệu tổng hợp và thông tin tài khoản. Hồ sơ sức khỏe và nhật ký cá nhân thuộc quyền riêng tư của chủ tài khoản.
                </span>
            </div>
        </div>
    </div>

    {{-- Tài khoản gần đây --}}
    <div class="col-lg-7">
        <div class="ft-card p-3 p-sm-4 h-100">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <h2 class="h6 fw-bold mb-0">Tài khoản gần đây</h2>
                @if ($hasUsersRoute)
                    <a href="{{ $usersRoute }}" class="small fw-semibold text-decoration-none">Xem tất cả →</a>
                @endif
            </div>

            @if ($recentUsers->isEmpty())
                <x-empty-state
                    icon="bi-people"
                    title="Chưa có dữ liệu tài khoản gần đây"
                    description="Chưa có tài khoản mới nào để hiển thị gần đây.">
                    @if ($hasUsersRoute)
                        <a href="{{ $usersRoute }}" class="btn btn-ft-outline btn-sm">Mở Quản lý tài khoản</a>
                    @endif
                </x-empty-state>
            @else
                <div class="table-responsive">
                    <table class="table ft-table ft-table-responsive-cards">
                        <thead>
                            <tr>
                                <th>Tài khoản</th>
                                <th>Vai trò</th>
                                <th>Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentUsers as $item)
                                <tr>
                                    <td data-label="Tài khoản" class="ft-cell-stack">
                                        <div class="fw-semibold ft-text-wrap">{{ $item->name }}</div>
                                        <div class="small text-muted ft-email-cell">{{ $item->email }}</div>
                                    </td>
                                    <td data-label="Vai trò">
                                        <x-status-badge :type="$item->role ?? 'user'" />
                                    </td>
                                    <td data-label="Trạng thái">
                                        <x-status-badge :type="!empty($item->is_active) ? 'active' : 'locked'" />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
