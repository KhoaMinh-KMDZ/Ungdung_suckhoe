@extends('layouts.base')

@section('title', '404 – Không tìm thấy trang | FitTrack')

@section('body')
@php
    $user = auth()->user();
    $workspaceUrl = url('/');
    $workspaceLabel = 'Về trang chủ FitTrack';

    if ($user) {
        if (($user->role ?? '') === 'admin' && \Illuminate\Support\Facades\Route::has('admin.dashboard')) {
            $workspaceUrl = route('admin.dashboard');
            $workspaceLabel = 'Về Dashboard Admin';
        } elseif (($user->role ?? '') === 'coach' && \Illuminate\Support\Facades\Route::has('coach.workout-plans.index')) {
            $workspaceUrl = route('coach.workout-plans.index');
            $workspaceLabel = 'Về khu vực Coach/PT';
        } elseif (\Illuminate\Support\Facades\Route::has('dashboard')) {
            $workspaceUrl = route('dashboard');
            $workspaceLabel = 'Về Dashboard cá nhân';
        } elseif (\Illuminate\Support\Facades\Route::has('health.profile.edit')) {
            $workspaceUrl = route('health.profile.edit');
            $workspaceLabel = 'Về Hồ sơ sức khỏe';
        }
    }
@endphp

<main class="min-vh-100 d-flex align-items-center justify-content-center p-4">
    <div class="ft-card p-4 p-md-5 text-center" style="max-width: 500px; width: 100%;">
        <div class="mx-auto mb-3 d-inline-flex align-items-center justify-content-center rounded-circle ft-badge-warning"
             style="width: 72px; height: 72px; font-size: 2rem;" aria-hidden="true">
            <i class="bi bi-compass"></i>
        </div>
        <div class="small fw-bold text-uppercase mb-1" style="color: var(--ft-amber); letter-spacing: 0.08em;">Lỗi 404</div>
        <h1 class="h4 fw-bold mb-2">Không tìm thấy trang bạn yêu cầu</h1>
        <p class="small text-muted mb-4">
            Đường dẫn có thể đã thay đổi, bị nhập nhầm hoặc dữ liệu bạn tìm không còn tồn tại trên hệ thống.
        </p>
        <div class="d-flex flex-wrap justify-content-center gap-2">
            <a href="{{ $workspaceUrl }}" class="btn btn-ft-primary px-4">
                <i class="bi bi-house-door me-1" aria-hidden="true"></i>{{ $workspaceLabel }}
            </a>
            <button type="button" onclick="history.back()" class="btn btn-ft-outline px-3">Quay lại trang trước</button>
        </div>
    </div>
</main>
@endsection
