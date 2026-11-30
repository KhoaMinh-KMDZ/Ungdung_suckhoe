@extends('layouts.admin')

@section('title', 'Quản lý tài khoản – Admin FitTrack')
@section('page_title', 'Quản lý tài khoản')

@section('content')
@php
    $usersSource = $users ?? [];
    $isPaginator = $usersSource instanceof \Illuminate\Pagination\AbstractPaginator;
    $paginatorWithQuery = $isPaginator ? $usersSource->withQueryString() : null;
    $previousPageUrl = $paginatorWithQuery ? $paginatorWithQuery->previousPageUrl() : null;

    $rowItems = $isPaginator
        ? collect($usersSource->items())
        : collect($usersSource);
    $usersIsEmpty = $rowItems->isEmpty();
    $isEmptyPaginatedPage = $usersIsEmpty && $previousPageUrl !== null;

    // Chỉ hiện tổng khi nguồn dữ liệu là LengthAwarePaginator
    $usersTotal = ($usersSource instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
        ? $usersSource->total()
        : null;

    $permissions = $permissions ?? [];
    $filters = $filters ?? ['q' => '', 'role' => '', 'status' => ''];
    $returnQuery = $returnQuery ?? [];

    $hasIndexRoute = \Illuminate\Support\Facades\Route::has('admin.users.index');
    $hasToggleStatusRoute = \Illuminate\Support\Facades\Route::has('admin.users.toggle-status');
    $hasToggleRoleRoute = \Illuminate\Support\Facades\Route::has('admin.users.toggle-role');

    $indexAction = $hasIndexRoute ? route('admin.users.index') : '#';
    $currentAdminId = auth()->id();
    $hasFilters = $filters['q'] !== '' || $filters['role'] !== '' || $filters['status'] !== '';

    $hasAnyVisibleAction = $rowItems->contains(function ($acc) use ($permissions, $hasToggleStatusRoute, $hasToggleRoleRoute) {
        $canStatus = (bool) ($acc->can_toggle_active ?? ($permissions[$acc->id]['can_toggle_active'] ?? false));
        $canRole = (bool) ($acc->can_toggle_role ?? ($permissions[$acc->id]['can_toggle_role'] ?? false));
        return ($canStatus && $hasToggleStatusRoute) || ($canRole && $hasToggleRoleRoute);
    });
@endphp

{{-- =====================================================================
     THANH TÌM KIẾM & BỘ LỌC
     ===================================================================== --}}
<div class="ft-card p-3 p-md-4 mb-4">
    @if (!$hasIndexRoute)
        <div class="ft-pending-banner mb-3" role="status">
            <i class="bi bi-hourglass-split mt-1 flex-shrink-0" aria-hidden="true"></i>
            <span><strong>Chờ tích hợp:</strong> Bộ lọc danh sách đang chờ kết nối hệ thống nên nút lọc đang tạm khóa.</span>
        </div>
    @endif

    @foreach (['expected_active', 'expected_role'] as $field)
        @error($field)
            <p class="text-danger small mb-2" role="alert">{{ $message }}</p>
        @enderror
    @endforeach

    <form method="GET" action="{{ $indexAction }}" class="row g-2 g-md-3 align-items-end">
        <div class="col-12 col-lg-5">
            <label for="searchUserInput" class="form-label small fw-semibold mb-1">Tìm theo họ tên hoặc email</label>
            <div class="input-group">
                <span class="input-group-text bg-white text-muted"><i class="bi bi-search" aria-hidden="true"></i></span>
                <input type="search"
                       id="searchUserInput"
                       name="q"
                       value="{{ $filters['q'] }}"
                       class="form-control"
                       placeholder="Nhập tên hoặc email tài khoản...">
            </div>
        </div>

        <div class="col-6 col-md-4 col-lg-2">
            <label for="filterRole" class="form-label small fw-semibold mb-1">Vai trò</label>
            <select id="filterRole" name="role" class="form-select">
                <option value="">Tất cả vai trò</option>
                <option value="user" @selected($filters['role'] === 'user')>Người tập</option>
                <option value="coach" @selected($filters['role'] === 'coach')>Coach/PT</option>
                <option value="admin" @selected($filters['role'] === 'admin')>Admin</option>
            </select>
        </div>

        <div class="col-6 col-md-4 col-lg-2">
            <label for="filterStatus" class="form-label small fw-semibold mb-1">Trạng thái</label>
            <select id="filterStatus" name="status" class="form-select">
                <option value="">Tất cả</option>
                <option value="active" @selected($filters['status'] === 'active')>Hoạt động</option>
                <option value="locked" @selected($filters['status'] === 'locked')>Đã khóa</option>
            </select>
        </div>

        <div class="col-12 col-md-4 col-lg-3 d-flex gap-2">
            <button type="submit"
                    class="btn btn-ft-primary flex-grow-1"
                    @disabled(!$hasIndexRoute)
                    @if(!$hasIndexRoute) data-pending-submit="1" aria-disabled="true" @endif>
                <i class="bi bi-funnel me-1" aria-hidden="true"></i>{{ $hasIndexRoute ? 'Lọc kết quả' : 'Lọc (Chờ tích hợp)' }}
            </button>
            @if ($hasFilters && $hasIndexRoute)
                <a href="{{ $indexAction }}" class="btn btn-ft-outline" aria-label="Xóa bộ lọc">Xóa lọc</a>
            @endif
        </div>
    </form>
</div>

{{-- =====================================================================
     BẢNG DANH SÁCH TÀI KHOẢN
     ===================================================================== --}}
<div class="ft-card p-3 p-md-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div class="min-w-0">
            <h2 class="h6 fw-bold mb-0">Danh sách tài khoản hệ thống</h2>
            @if ($usersTotal !== null)
                <div class="small text-muted">
                    Tổng cộng <strong class="ft-num">{{ number_format((int) $usersTotal, 0, ',', '.') }}</strong> tài khoản phù hợp
                </div>
            @endif
        </div>
    </div>

    @if ($isEmptyPaginatedPage)
        <x-empty-state
            icon="bi-files"
            title="Trang này chưa có bản ghi"
            description="Bạn đang ở trang không còn tài khoản hiển thị. Quay lại trang trước để tiếp tục xem danh sách với bộ lọc hiện tại.">
            <a href="{{ $previousPageUrl }}" class="btn btn-ft-primary btn-sm">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Về trang trước
            </a>
        </x-empty-state>

        <x-pagination :paginator="$usersSource" item-label="tài khoản" />
    @elseif ($usersIsEmpty)
        <x-empty-state
            icon="bi-person-x"
            title="Không tìm thấy tài khoản phù hợp"
            description="Thử thay đổi từ khóa tìm kiếm hoặc đặt lại bộ lọc vai trò và trạng thái.">
            @if ($hasFilters && $hasIndexRoute)
                <a href="{{ $indexAction }}" class="btn btn-ft-outline btn-sm">Đặt lại bộ lọc</a>
            @endif
        </x-empty-state>
    @else
        <div class="table-responsive">
            <table class="table ft-table ft-table-responsive-cards">
                <thead>
                    <tr>
                        <th>
                            <span class="d-none d-xl-inline">Họ tên</span>
                            <span class="d-xl-none">Tài khoản</span>
                        </th>
                        <th class="d-none d-xl-table-cell">Email</th>
                        <th>Vai trò</th>
                        <th>Trạng thái</th>
                        @if ($hasAnyVisibleAction)
                            <th class="text-end">Thao tác</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rowItems as $account)
                        @php
                            $isSelf = $currentAdminId !== null && (int) $account->id === (int) $currentAdminId;
                            $isCoach = ($account->role ?? '') === 'coach';
                            $isActive = (bool) ($account->is_active ?? false);

                            $showStatusBtn = (bool) ($account->can_toggle_active ?? ($permissions[$account->id]['can_toggle_active'] ?? false))
                                && $hasToggleStatusRoute;
                            $showRoleBtn = (bool) ($account->can_toggle_role ?? ($permissions[$account->id]['can_toggle_role'] ?? false))
                                && $hasToggleRoleRoute;

                            $avatarUrl = !empty($account->avatar)
                                ? asset('storage/' . ltrim($account->avatar, '/'))
                                : asset('images/avatar-default.svg');

                            $toggleStatusUrl = $showStatusBtn ? route('admin.users.toggle-status', ['user' => $account->id, ...$returnQuery]) : '#';
                            $toggleRoleUrl = $showRoleBtn ? route('admin.users.toggle-role', ['user' => $account->id, ...$returnQuery]) : '#';
                        @endphp
                        <tr>
                            <td data-label="Họ tên" class="ft-cell-stack">
                                <div class="d-inline-flex align-items-center gap-2 text-start min-w-0">
                                    <img src="{{ $avatarUrl }}"
                                         alt=""
                                         onerror="this.src='{{ asset('images/avatar-default.svg') }}'"
                                         class="ft-avatar-sm d-none d-xl-block">
                                    <div class="min-w-0">
                                        <div class="fw-semibold ft-text-wrap">
                                            {{ $account->name }}
                                            @if ($isSelf)
                                                <span class="badge bg-light text-muted border ms-1 fw-normal">Bạn</span>
                                            @endif
                                        </div>
                                        <div class="small text-muted ft-text-wrap d-none d-md-block d-xl-none mt-1">
                                            {{ $account->email }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td data-label="Email" class="text-muted ft-email-cell ft-cell-stack d-md-none d-xl-table-cell">
                                {{ $account->email }}
                            </td>

                            <td data-label="Vai trò" class="ft-nowrap">
                                <x-status-badge :type="$account->role ?? 'user'" />
                            </td>

                            <td data-label="Trạng thái" class="ft-nowrap">
                                <x-status-badge :type="$isActive ? 'active' : 'locked'" />
                            </td>

                            @if ($hasAnyVisibleAction)
                                <td data-label="Thao tác" class="text-end ft-cell-stack">
                                    @if ($showRoleBtn || $showStatusBtn)
                                        <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                            @if ($showRoleBtn)
                                                <button type="button"
                                                        class="btn btn-ft-outline btn-sm ft-nowrap"
                                                        data-confirm-trigger
                                                        data-action="{{ $toggleRoleUrl }}"
                                                        data-expected-role="{{ $account->role }}"
                                                        data-pending="0"
                                                        data-method="PATCH"
                                                        data-title="{{ $isCoach ? 'Thu hồi quyền Coach/PT' : 'Cấp quyền Coach/PT' }}"
                                                        data-target-name="{{ $account->name }} ({{ $account->email }})"
                                                        data-message="{{ $isCoach
                                                            ? 'Tài khoản này sẽ chuyển về vai trò Người tập và không còn quyền truy cập khu vực Coach/PT. Giáo án đã tạo vẫn được giữ nguyên.'
                                                            : 'Tài khoản này sẽ được cấp vai trò Coach/PT để tạo và quản lý giáo án mẫu.' }}"
                                                        data-confirm-label="{{ $isCoach ? 'Thu hồi Coach' : 'Cấp quyền Coach' }}"
                                                        data-tone="primary">
                                                    <i class="bi {{ $isCoach ? 'bi-person-down' : 'bi-award' }} me-1" aria-hidden="true"></i>
                                                    {{ $isCoach ? 'Thu hồi Coach' : 'Cấp Coach' }}
                                                </button>
                                            @endif

                                            @if ($showStatusBtn)
                                                <button type="button"
                                                        class="btn {{ $isActive ? 'btn-ft-danger-soft' : 'btn-ft-soft' }} btn-sm ft-nowrap"
                                                        data-confirm-trigger
                                                        data-action="{{ $toggleStatusUrl }}"
                                                        data-expected-active="{{ $isActive ? '1' : '0' }}"
                                                        data-pending="0"
                                                        data-method="PATCH"
                                                        data-title="{{ $isActive ? 'Khóa tài khoản' : 'Mở khóa tài khoản' }}"
                                                        data-target-name="{{ $account->name }} ({{ $account->email }})"
                                                        data-message="{{ $isActive
                                                            ? 'Sau khi khóa, tài khoản này sẽ không thể đăng nhập vào FitTrack cho tới khi được mở khóa lại.'
                                                            : 'Tài khoản sẽ được khôi phục trạng thái hoạt động và có thể đăng nhập lại ngay.' }}"
                                                        data-confirm-label="{{ $isActive ? 'Khóa tài khoản' : 'Mở khóa' }}"
                                                        data-tone="{{ $isActive ? 'danger' : 'primary' }}">
                                                    <i class="bi {{ $isActive ? 'bi-lock' : 'bi-unlock' }} me-1" aria-hidden="true"></i>
                                                    {{ $isActive ? 'Khóa' : 'Mở khóa' }}
                                                </button>
                                            @endif
                                        </div>
                                    @else
                                        <span class="small text-muted">—</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$usersSource" item-label="tài khoản" />
    @endif
</div>
@endsection
