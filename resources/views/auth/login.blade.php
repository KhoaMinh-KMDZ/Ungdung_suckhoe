@extends('layouts.app')

@section('title', 'Đăng nhập – FitTrack')
@section('public_layout', '1')

@section('content')
@php
    // Chỉ bật gửi khi điểm nối xử lý đăng nhập (login.submit) đã sẵn sàng
    $hasLoginSubmit = \Illuminate\Support\Facades\Route::has('login.submit');
    $loginAction = $hasLoginSubmit ? route('login.submit') : '#';
    $hasRegisterRoute = \Illuminate\Support\Facades\Route::has('register');
    $registerUrl = $hasRegisterRoute ? route('register') : '#';
@endphp

<div class="ft-auth-wrap">
    <div class="ft-auth-card">
        <div class="text-center mb-4">
            <div class="d-inline-flex mb-2">
                <x-brand-logo />
            </div>
            <h1 class="h4 fw-bold mt-2 mb-1">Chào mừng trở lại</h1>
            <p class="small text-muted mb-0">Đăng nhập để tiếp tục theo dõi sức khỏe và mục tiêu của bạn.</p>
        </div>

        <x-flash-alert />

        @if (!$hasLoginSubmit)
            <div class="ft-pending-banner mb-3" role="status">
                <i class="bi bi-hourglass-split mt-1 flex-shrink-0" aria-hidden="true"></i>
                <span><strong>Chờ tích hợp:</strong> Chức năng đăng nhập đang chờ kết nối hệ thống nên nút gửi đang tạm khóa.</span>
            </div>
        @endif

        @if (session('account_locked') || $errors->has('account_locked'))
            <div class="ft-alert ft-alert-danger d-flex align-items-start gap-2 mb-3 small" role="alert">
                <i class="bi bi-lock-fill mt-1 flex-shrink-0" aria-hidden="true"></i>
                <div class="ft-text-wrap">
                    <strong>Tài khoản đã bị khóa:</strong>
                    {{ session('account_locked') ?? $errors->first('account_locked') }}
                </div>
            </div>
        @endif

        @if ($errors->has('auth'))
            <div class="ft-alert ft-alert-danger d-flex align-items-start gap-2 mb-3 small" role="alert">
                <i class="bi bi-exclamation-circle-fill mt-1 flex-shrink-0" aria-hidden="true"></i>
                <div class="ft-text-wrap">{{ $errors->first('auth') }}</div>
            </div>
        @endif

        <form method="POST" action="{{ $loginAction }}" data-submit-loading novalidate>
            @csrf

            <x-form-field
                name="email"
                label="Email"
                type="email"
                placeholder="ban@example.com"
                autocomplete="email"
                :required="true"
            />

            <x-form-field
                name="password"
                label="Mật khẩu"
                type="password"
                placeholder="Nhập mật khẩu của bạn"
                autocomplete="current-password"
                :required="true"
            />

            <div class="d-flex align-items-center justify-content-between mb-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" id="rememberMe" value="1"
                           @checked(old('remember'))>
                    <label class="form-check-label small text-muted" for="rememberMe">Ghi nhớ đăng nhập</label>
                </div>
            </div>

            <button type="submit"
                    class="btn btn-ft-primary w-100 py-2"
                    @disabled(!$hasLoginSubmit)
                    @if(!$hasLoginSubmit) data-pending-submit="1" aria-disabled="true" @endif>
                <span class="btn-label">{{ $hasLoginSubmit ? 'Đăng nhập' : 'Đăng nhập (Chờ tích hợp)' }}</span>
                <span class="btn-spinner" aria-hidden="true">
                    <span class="spinner-border spinner-border-sm"></span>
                    <span>Đang đăng nhập...</span>
                </span>
            </button>
        </form>

        <div class="text-center small text-muted mt-4 pt-3 border-top">
            Chưa có tài khoản FitTrack?
            @if ($hasRegisterRoute)
                <a href="{{ $registerUrl }}" class="fw-semibold text-decoration-none">Đăng ký ngay</a>
            @else
                <span class="fw-semibold text-muted">Đăng ký (Chờ tích hợp)</span>
            @endif
        </div>
    </div>
</div>
@endsection
