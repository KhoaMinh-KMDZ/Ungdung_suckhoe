@props([
    'route' => null,
    'href' => null,
    'active' => null,
    'icon' => 'bi-circle',
    'label' => '',
    'badge' => null,
    'hideIfMissing' => false,
])

@php
    $routeExists = $route ? \Illuminate\Support\Facades\Route::has($route) : false;
    $resolvedHref = $href ?? ($routeExists ? route($route) : null);
    $isActive = $active !== null
        ? (bool) $active
        : ($route && request()->routeIs($route . '*'));
@endphp

@if ($resolvedHref || !$hideIfMissing)
    @if ($resolvedHref)
        <a href="{{ $resolvedHref }}"
           class="ft-nav-link {{ $isActive ? 'is-active' : '' }}"
           @if($isActive) aria-current="page" @endif>
            <span class="d-inline-flex align-items-center gap-2 text-truncate">
                <i class="bi {{ $icon }} fs-6" aria-hidden="true"></i>
                <span class="text-truncate">{{ $label }}</span>
            </span>
            @if ($badge)
                <span class="ft-role-pill ft-badge-neutral py-0 px-2" style="font-size: 0.7rem;">{{ $badge }}</span>
            @endif
        </a>
    @else
        <span class="ft-nav-link is-disabled"
              role="link"
              aria-disabled="true"
              title="Tính năng đang được hoàn thiện">
            <span class="d-inline-flex align-items-center gap-2 text-truncate">
                <i class="bi {{ $icon }} fs-6" aria-hidden="true"></i>
                <span class="text-truncate">{{ $label }}</span>
            </span>
            <span class="ft-role-pill ft-badge-neutral py-0 px-2 flex-shrink-0" style="font-size: 0.66rem;">Sắp có</span>
        </span>
    @endif
@endif
