@extends('layouts.base')

@section('body')
@php
    $user = auth()->user();
    $forcePublic = trim($__env->yieldContent('public_layout')) === '1';
    $showAppShell = $user && !$forcePublic;

    $avatarUrl = ($user && !empty($user->avatar))
        ? asset('storage/' . ltrim($user->avatar, '/'))
        : asset('images/avatar-default.svg');

    $hasLogoutRoute = \Illuminate\Support\Facades\Route::has('logout');
    $logoutRoute = $hasLogoutRoute ? route('logout') : '#';
    $loginRoute = \Illuminate\Support\Facades\Route::has('login') ? route('login') : '#';
    $registerRoute = \Illuminate\Support\Facades\Route::has('register') ? route('register') : '#';
@endphp

@if (!$showAppShell)
    {{-- ================================================================
         PUBLIC NAVBAR (Khách vãng lai & Trang Landing / Đăng nhập / Đăng ký)
         ================================================================ --}}
    <nav class="navbar navbar-expand-lg ft-public-nav sticky-top" aria-label="Điều hướng chính">
        <div class="container">
            <x-brand-logo />

            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#ftPublicNav"
                    aria-controls="ftPublicNav" aria-expanded="false" aria-label="Mở menu điều hướng">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="ftPublicNav">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-lg-2">
                    <li class="nav-item">
                        <a class="nav-link fw-medium px-3" href="{{ url('/#huong-dan') }}">Cách bắt đầu</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-medium px-3" href="{{ url('/#cong-cu-bmi') }}">Tính nhanh BMI</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-medium px-3" href="{{ url('/#tinh-nang') }}">Tính năng</a>
                    </li>
                    @if (\Illuminate\Support\Facades\Route::has('workout.exercises.index'))
                        <li class="nav-item">
                            <a class="nav-link fw-medium px-3" href="{{ route('workout.exercises.index') }}">Thư viện bài tập</a>
                        </li>
                    @endif
                    @if (\Illuminate\Support\Facades\Route::has('articles.index'))
                        <li class="nav-item">
                            <a class="nav-link fw-medium px-3" href="{{ route('articles.index') }}">Bài viết</a>
                        </li>
                    @endif
                </ul>

                <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center gap-2 pt-2 pt-lg-0">
                    @auth
                        @php
                            $workspaceRoute = match ($user->role ?? 'user') {
                                'admin' => \Illuminate\Support\Facades\Route::has('admin.dashboard') ? route('admin.dashboard') : url('/'),
                                'coach' => \Illuminate\Support\Facades\Route::has('coach.workout-plans.index') ? route('coach.workout-plans.index') : url('/'),
                                default => \Illuminate\Support\Facades\Route::has('dashboard') ? route('dashboard')
                                    : (\Illuminate\Support\Facades\Route::has('health.profile.edit') ? route('health.profile.edit') : url('/')),
                            };
                        @endphp
                        <a href="{{ $workspaceRoute }}" class="btn btn-ft-primary px-3">
                            <i class="bi bi-grid me-1" aria-hidden="true"></i>Vào khu vực của tôi
                        </a>
                    @else
                        <a href="{{ $loginRoute }}" class="btn btn-ft-outline px-3">Đăng nhập</a>
                        <a href="{{ $registerRoute }}" class="btn btn-ft-primary px-3">Đăng ký miễn phí</a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <main>
        @yield('content')
    </main>

    <footer class="border-top py-4 mt-5 bg-white">
        <div class="container d-flex flex-column flex-md-row align-items-center justify-content-between gap-2 small text-muted">
            <div class="d-flex align-items-center gap-2">
                <strong class="text-dark">FitTrack</strong>
                <span>• Ứng dụng theo dõi sức khỏe và tập luyện hằng ngày</span>
            </div>
            <div>Chăm sóc cơ thể đều đặn, nhẹ nhàng mỗi ngày</div>
        </div>
    </footer>
@else
    {{-- ================================================================
         AUTHENTICATED USER APP SHELL (Sidebar desktop + Offcanvas mobile)
         ================================================================ --}}
    @php
        $renderUserMenu = function () use ($user) {
            return view('layouts.partials.user-nav', ['user' => $user]);
        };
    @endphp

    <div class="ft-shell">
        {{-- Desktop Sidebar --}}
        <aside class="ft-sidebar d-none d-lg-flex p-3" aria-label="Menu người tập">
            <div class="px-2 pb-3 mb-2 border-bottom">
                <x-brand-logo subtitle="Theo dõi sức khỏe hằng ngày" />
            </div>

            <nav class="flex-grow-1 d-flex flex-column gap-1">
                {!! $renderUserMenu() !!}
            </nav>

            <div class="pt-3 mt-3 border-top">
                <div class="d-flex align-items-center gap-2 px-2 mb-2">
                    <img src="{{ $avatarUrl }}"
                         alt="Ảnh đại diện của {{ $user->name }}"
                         onerror="this.src='{{ asset('images/avatar-default.svg') }}'"
                         class="ft-avatar-sm">
                    <div class="min-w-0">
                        <div class="fw-semibold small text-truncate">{{ $user->name }}</div>
                        <div class="text-muted text-truncate" style="font-size: 0.74rem;">{{ $user->email }}</div>
                    </div>
                </div>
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

        {{-- Mobile Offcanvas Sidebar --}}
        <div class="offcanvas offcanvas-start" tabindex="-1" id="ftUserOffcanvas" aria-labelledby="ftUserOffcanvasLabel" style="max-width: 290px;">
            <div class="offcanvas-header border-bottom">
                <div id="ftUserOffcanvasLabel"><x-brand-logo subtitle="Người tập" /></div>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Đóng menu"></button>
            </div>
            <div class="offcanvas-body d-flex flex-column justify-content-between p-3">
                <nav class="d-flex flex-column gap-1">
                    {!! $renderUserMenu() !!}
                </nav>
                <div class="pt-3 mt-3 border-top">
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

        {{-- Main Content Area --}}
        <div class="ft-main">
            <header class="ft-topbar px-3 px-lg-4 d-flex align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <button class="btn btn-ft-outline btn-sm d-lg-none" type="button"
                            data-bs-toggle="offcanvas" data-bs-target="#ftUserOffcanvas"
                            aria-controls="ftUserOffcanvas" aria-label="Mở menu điều hướng">
                        <i class="bi bi-list fs-5" aria-hidden="true"></i>
                    </button>
                    <h1 class="h6 fw-bold mb-0 text-truncate">@yield('page_title', 'Không gian sức khỏe')</h1>
                </div>

                <div class="d-flex align-items-center gap-2">
                    @yield('topbar_actions')
                    <x-status-badge :type="$user->role ?? 'user'" class="d-none d-sm-inline-flex" />
                </div>
            </header>

            <main class="ft-content">
                <x-flash-alert />
                @yield('content')
            </main>
        </div>
    </div>
@endif
@endsection
