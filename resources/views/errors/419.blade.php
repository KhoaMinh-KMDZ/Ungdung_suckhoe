@extends('layouts.base')

@section('title', '419 – '.__('khoa_auth.expired.heading', [], 'vi').' | FitTrack')

@section('body')
<main class="min-vh-100 d-flex align-items-center justify-content-center p-4">
    <div class="ft-card p-4 p-md-5 text-center" style="max-width: 500px; width: 100%;">
        <div class="mx-auto mb-3 d-inline-flex align-items-center justify-content-center rounded-circle ft-badge-warning"
             style="width: 72px; height: 72px; font-size: 2rem;" aria-hidden="true">
            <i class="bi bi-clock-history"></i>
        </div>
        <div class="small fw-bold text-uppercase mb-1" style="color: var(--ft-amber); letter-spacing: 0.08em;">
            {{ __('khoa_auth.expired.code', [], 'vi') }}
        </div>
        <h1 class="h4 fw-bold mb-2">{{ __('khoa_auth.expired.heading', [], 'vi') }}</h1>
        <p class="small text-muted mb-4">{{ __('khoa_auth.expired.instructions', [], 'vi') }}</p>
        <div class="d-flex flex-wrap justify-content-center gap-2">
            <a href="{{ route('home') }}" class="btn {{ auth()->check() ? 'btn-ft-primary' : 'btn-ft-outline' }} px-4">
                <i class="bi bi-house-door me-1" aria-hidden="true"></i>{{ __('khoa_auth.expired.home', [], 'vi') }}
            </a>
            @guest
                <a href="{{ route('login') }}" class="btn btn-ft-primary px-4">
                    {{ __('khoa_auth.expired.login', [], 'vi') }}
                </a>
            @endguest
        </div>
    </div>
</main>
@endsection
