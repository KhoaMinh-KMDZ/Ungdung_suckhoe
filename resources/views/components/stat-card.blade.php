@props([
    'label',
    'value' => null,
    'unit' => null,
    'hint' => null,
    'icon' => 'bi-activity',
    'tone' => 'success', // success | teal | warning | danger | neutral
])

@php
    $toneClass = match ($tone) {
        'teal' => 'ft-badge-teal',
        'warning' => 'ft-badge-warning',
        'danger' => 'ft-badge-danger',
        'neutral' => 'ft-badge-neutral',
        default => 'ft-badge-success',
    };
    $isMissing = $value === null || $value === '';
@endphp

<div {{ $attributes->merge(['class' => 'ft-stat-card']) }}>
    <div class="d-flex align-items-start justify-content-between gap-2">
        <div class="min-w-0 flex-grow-1">
            <div class="text-muted small fw-medium mb-1 ft-text-wrap">{{ $label }}</div>
            @if ($isMissing)
                <div class="small fw-semibold text-muted mt-1">Chưa có dữ liệu</div>
            @else
                <div class="ft-stat-value ft-num">
                    <span>{{ $value }}</span>@if($unit)<span class="ft-stat-unit">{{ $unit }}</span>@endif
                </div>
            @endif
        </div>
        <span class="ft-stat-icon {{ $toneClass }}" aria-hidden="true">
            <i class="bi {{ $icon }}"></i>
        </span>
    </div>
    @if ($hint)
        <div class="small text-muted mt-2 ft-text-wrap">{{ $hint }}</div>
    @endif
    {{ $slot }}
</div>
