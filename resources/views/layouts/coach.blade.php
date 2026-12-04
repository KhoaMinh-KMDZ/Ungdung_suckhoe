@extends('layouts.base')

@section('body')
@php
    $user = auth()->user();
    $avatarUrl = ($user && !empty($user->avatar))
        ? asset('storage/' . ltrim($user->avatar, '/'))
        : asset('images/avatar-default.svg');
    $hasLogoutRoute = \Illuminate\Support\Facades\Route::has('logout');
    $logoutRoute = $hasLogoutRoute ? route('logout') : '#';
@endphp

<div class="ft-shell">
    {{-- Desktop Coach Sidebar --}}
    <aside class="ft-sidebar d-none d-lg-flex p-3" aria-label="Menu Huấn luyện viên">
        <div class="px-2 pb-3 mb-2 border-bottom">
            <x-brand-logo subtitle="Cổng Huấn luyện viên" />
        </div>

        <nav class="flex-grow-1 d-flex flex-column gap-1">
            @include('layouts.partials.coach-nav')
        </nav>

        <div class="pt-3 mt-3 border-top">
            @if (\Illuminate\Support\Facades\Route::has('dashboard'))
                <a href="{{ route('dashboard') }}" class="btn btn-ft-primary btn-sm w-100 mb-3">
                    <i class="bi bi-person-workspace me-1" aria-hidden="true"></i>Vào khu vực người tập
                </a>
            @endif
            @if ($user)
                <div class="d-flex align-items-center gap-2 px-2 mb-2">
                    <img src="{{ $avatarUrl }}"
                         alt="Ảnh đại diện {{ $user->name }}"
                         onerror="this.src='{{ asset('images/avatar-default.svg') }}'"
                         class="ft-avatar-sm">
                    <div class="min-w-0">
                        <div class="fw-semibold small text-truncate">{{ $user->name }}</div>
                        <x-status-badge type="coach" class="mt-1" />
                    </div>
                </div>
            @endif
            <form method="POST" action="{{ $logoutRoute }}" class="m-0">
                @csrf
                <button type="submit"
                        class="btn btn-ft-outline btn-sm w-100"
                        @disabled(!$hasLogoutRoute)
                        @if(!$hasLogoutRoute) data-pending-submit="1" aria-disabled="true" title="Chức năng đang chờ tích hợp" @endif>
                    <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>{{ $hasLogoutRoute ? 'Đăng xuất' : 'Đăng xuất (Chờ tích hợp)' }}
                </button>
            </form>
        </div>
    </aside>

    {{-- Mobile Coach Offcanvas --}}
    <div class="offcanvas offcanvas-start" tabindex="-1" id="ftCoachOffcanvas" aria-labelledby="ftCoachOffcanvasLabel" style="max-width: 290px;">
        <div class="offcanvas-header border-bottom">
            <div id="ftCoachOffcanvasLabel"><x-brand-logo subtitle="Coach / PT" /></div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Đóng menu"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column justify-content-between p-3">
            <nav class="d-flex flex-column gap-1">
                @include('layouts.partials.coach-nav')
            </nav>
            <div class="pt-3 mt-3 border-top">
                @if (\Illuminate\Support\Facades\Route::has('dashboard'))
                    <a href="{{ route('dashboard') }}" class="btn btn-ft-primary btn-sm w-100 mb-2">
                        <i class="bi bi-person-workspace me-1" aria-hidden="true"></i>Vào khu vực người tập
                    </a>
                @endif
                <form method="POST" action="{{ $logoutRoute }}" class="m-0">
                    @csrf
                    <button type="submit"
                            class="btn btn-ft-outline btn-sm w-100"
                            @disabled(!$hasLogoutRoute)
                            @if(!$hasLogoutRoute) data-pending-submit="1" aria-disabled="true" title="Chức năng đang chờ tích hợp" @endif>
                        <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>{{ $hasLogoutRoute ? 'Đăng xuất' : 'Đăng xuất (Chờ tích hợp)' }}
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Coach Main Area --}}
    <div class="ft-main">
        <header class="ft-topbar px-3 px-lg-4 d-flex align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <button class="btn btn-ft-outline btn-sm d-lg-none" type="button"
                        data-bs-toggle="offcanvas" data-bs-target="#ftCoachOffcanvas"
                        aria-controls="ftCoachOffcanvas" aria-label="Mở menu Coach">
                    <i class="bi bi-list fs-5" aria-hidden="true"></i>
                </button>
                <h1 class="h6 fw-bold mb-0 text-truncate">@yield('page_title', 'Không gian Huấn luyện viên')</h1>
            </div>

            <div class="d-flex align-items-center gap-2">
                @yield('topbar_actions')
                <x-status-badge type="coach" class="d-none d-sm-inline-flex" />
            </div>
        </header>

        <main class="ft-content">
            <x-flash-alert />
            @yield('content')
        </main>
    </div>
</div>
@endsection
