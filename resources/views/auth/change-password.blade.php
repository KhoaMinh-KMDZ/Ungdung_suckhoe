@php
    $role = auth()->user()->role ?? 'user';
    $layout = match ($role) {
        'admin' => 'layouts.admin',
        'coach' => session('workspace_area', 'coach') === 'coach' ? 'layouts.coach' : 'layouts.app',
        default => 'layouts.app',
    };
    // Chỉ bật gửi khi điểm nối xử lý đổi mật khẩu (password.change.update) đã sẵn sàng
    $hasUpdateRoute = \Illuminate\Support\Facades\Route::has('password.change.update');
    $updateAction = $hasUpdateRoute ? route('password.change.update') : '#';
@endphp

@extends($layout)

@section('title', 'Đổi mật khẩu – FitTrack')
@section('page_title', 'Đổi mật khẩu')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6 col-md-8">
        <div class="ft-card p-3 p-sm-4">
            <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
                <span class="ft-stat-icon ft-badge-success"><i class="bi bi-shield-lock" aria-hidden="true"></i></span>
                <div class="min-w-0">
                    <h2 class="h5 fw-bold mb-1">Cập nhật mật khẩu</h2>
                    <p class="small text-muted mb-0">Để bảo mật, mật khẩu sẽ được nhập lại sau mỗi lần gửi thất bại.</p>
                </div>
            </div>

            @if (!$hasUpdateRoute)
                <div class="ft-pending-banner mb-3" role="status">
                    <i class="bi bi-hourglass-split mt-1 flex-shrink-0" aria-hidden="true"></i>
                    <span><strong>Chờ tích hợp:</strong> Chức năng đổi mật khẩu đang chờ kết nối hệ thống nên nút lưu đang tạm khóa.</span>
                </div>
            @endif

            <form method="POST" action="{{ $updateAction }}" data-submit-loading novalidate>
                @csrf
                @method('PUT')

                <x-form-field
                    name="current_password"
                    label="Mật khẩu hiện tại"
                    type="password"
                    placeholder="Nhập mật khẩu đang dùng"
                    autocomplete="current-password"
                    :keep-old="false"
                    :required="true"
                />

                <x-form-field
                    name="password"
                    label="Mật khẩu mới"
                    type="password"
                    placeholder="Tối thiểu 6 ký tự"
                    autocomplete="new-password"
                    hint="Mật khẩu mới cần khác mật khẩu hiện tại, tối thiểu 6 ký tự và tối đa 72 byte."
                    :keep-old="false"
                    :required="true"
                />

                <x-form-field
                    name="password_confirmation"
                    label="Xác nhận mật khẩu mới"
                    type="password"
                    placeholder="Nhập lại mật khẩu mới"
                    autocomplete="new-password"
                    :keep-old="false"
                    :required="true"
                />

                <div class="d-flex flex-wrap justify-content-end gap-2 pt-2">
                    <button type="submit"
                            class="btn btn-ft-primary px-4"
                            @disabled(!$hasUpdateRoute)
                            @if(!$hasUpdateRoute) data-pending-submit="1" aria-disabled="true" @endif>
                        <span class="btn-label">{{ $hasUpdateRoute ? 'Lưu mật khẩu mới' : 'Lưu mật khẩu (Chờ tích hợp)' }}</span>
                        <span class="btn-spinner" aria-hidden="true">
                            <span class="spinner-border spinner-border-sm"></span>
                            <span>Đang lưu...</span>
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
