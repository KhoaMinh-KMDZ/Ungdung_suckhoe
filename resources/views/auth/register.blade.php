@extends('layouts.app')

@section('title', 'Đăng ký tài khoản – FitTrack')
@section('public_layout', '1')

@section('content')
@php
    // Chỉ bật gửi khi điểm nối xử lý đăng ký (register.submit) đã sẵn sàng
    $hasRegisterSubmit = \Illuminate\Support\Facades\Route::has('register.submit');
    $registerAction = $hasRegisterSubmit ? route('register.submit') : '#';
    $hasLoginRoute = \Illuminate\Support\Facades\Route::has('login');
    $loginUrl = $hasLoginRoute ? route('login') : '#';
@endphp

<div class="ft-auth-wrap">
    <div class="ft-auth-card">
        <div class="text-center mb-4">
            <div class="d-inline-flex mb-2">
                <x-brand-logo />
            </div>
            <h1 class="h4 fw-bold mt-2 mb-1">Tạo tài khoản FitTrack</h1>
            <p class="small text-muted mb-0">Bắt đầu theo dõi cân nặng, tập luyện và dinh dưỡng miễn phí.</p>
        </div>

        <x-flash-alert />

        @if (!$hasRegisterSubmit)
            <div class="ft-pending-banner mb-3" role="status">
                <i class="bi bi-hourglass-split mt-1 flex-shrink-0" aria-hidden="true"></i>
                <span><strong>Chờ tích hợp:</strong> Chức năng đăng ký đang chờ kết nối hệ thống nên nút gửi đang tạm khóa.</span>
            </div>
        @endif

        <form method="POST" action="{{ $registerAction }}" data-submit-loading novalidate>
            @csrf

            <x-form-field
                name="name"
                label="Họ và tên"
                type="text"
                placeholder="Ví dụ: Lê Văn An"
                autocomplete="name"
                :required="true"
            />

            <x-form-field
                name="email"
                label="Email"
                type="email"
                placeholder="ban@example.com"
                autocomplete="email"
                hint="Mỗi địa chỉ email chỉ đăng ký một tài khoản."
                :required="true"
            />

            <x-form-field
                name="password"
                label="Mật khẩu"
                type="password"
                placeholder="Tối thiểu 6 ký tự"
                autocomplete="new-password"
                hint="Tối thiểu 6 ký tự, tối đa 72 byte. Ký tự có dấu có thể chiếm nhiều byte."
                :required="true"
            />

            <x-form-field
                name="password_confirmation"
                label="Xác nhận mật khẩu"
                type="password"
                placeholder="Nhập lại mật khẩu"
                autocomplete="new-password"
                :required="true"
            />

            <button type="submit"
                    class="btn btn-ft-primary w-100 py-2 mt-1"
                    @disabled(!$hasRegisterSubmit)
                    @if(!$hasRegisterSubmit) data-pending-submit="1" aria-disabled="true" @endif>
                <span class="btn-label">{{ $hasRegisterSubmit ? 'Đăng ký tài khoản' : 'Đăng ký (Chờ tích hợp)' }}</span>
                <span class="btn-spinner" aria-hidden="true">
                    <span class="spinner-border spinner-border-sm"></span>
                    <span>Đang tạo tài khoản...</span>
                </span>
            </button>
        </form>

        <div class="text-center small text-muted mt-4 pt-3 border-top">
            Đã có tài khoản?
            @if ($hasLoginRoute)
                <a href="{{ $loginUrl }}" class="fw-semibold text-decoration-none">Đăng nhập</a>
            @else
                <span class="fw-semibold text-muted">Đăng nhập (Chờ tích hợp)</span>
            @endif
        </div>
    </div>
</div>
@endsection
