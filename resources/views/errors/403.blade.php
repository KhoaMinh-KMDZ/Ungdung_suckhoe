@extends('layouts.base')

@section('title', '403 – Không có quyền truy cập | FitTrack')

@section('body')
@php
    $user = auth()->user();
    $safeUrl = url('/');
    $safeLabel = 'Về trang chủ';

    if ($user) {
        if (($user->role ?? '') === 'admin' && \Illuminate\Support\Facades\Route::has('admin.dashboard')) {
            $safeUrl = route('admin.dashboard');
            $safeLabel = 'Về Dashboard Admin';
        } elseif (($user->role ?? '') === 'coach' && \Illuminate\Support\Facades\Route::has('coach.workout-plans.index')) {
            $safeUrl = route('coach.workout-plans.index');
            $safeLabel = 'Về khu vực Coach/PT';
        } elseif (\Illuminate\Support\Facades\Route::has('dashboard')) {
            $safeUrl = route('dashboard');
            $safeLabel = 'Về Dashboard cá nhân';
        } elseif (\Illuminate\Support\Facades\Route::has('health.profile.edit')) {
            $safeUrl = route('health.profile.edit');
            $safeLabel = 'Về Hồ sơ sức khỏe';
        }
    }
@endphp

<main class="min-vh-100 d-flex align-items-center justify-content-center p-4">
    <div class="ft-card p-4 p-md-5 text-center" style="max-width: 500px; width: 100%;">
        <div class="mx-auto mb-3 d-inline-flex align-items-center justify-content-center rounded-circle ft-badge-danger"
             style="width: 72px; height: 72px; font-size: 2rem;" aria-hidden="true">
            <i class="bi bi-shield-lock"></i>
        </div>
        <div class="small fw-bold text-uppercase mb-1" style="color: var(--ft-danger); letter-spacing: 0.08em;">Lỗi 403</div>
        <h1 class="h4 fw-bold mb-2">Bạn không có quyền truy cập trang này</h1>
        <p class="small text-muted mb-4">
            Khu vực bạn vừa mở dành cho vai trò khác hoặc thuộc dữ liệu cá nhân của tài khoản khác. Nếu bạn nghĩ đây là nhầm lẫn, hãy liên hệ quản trị viên.
        </p>
        <div class="d-flex flex-wrap justify-content-center gap-2">
            <a href="{{ $safeUrl }}" class="btn btn-ft-primary px-4">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>{{ $safeLabel }}
            </a>
            <a href="{{ url('/') }}" class="btn btn-ft-outline px-3">Trang chủ</a>
        </div>
    </div>
</main>
@endsection
