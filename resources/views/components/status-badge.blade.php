@props([
    'type' => 'neutral', // active | locked | user | coach | admin | success | warning | danger | neutral
    'label' => null,
])

@php
    $map = [
        'active'  => ['class' => 'ft-badge-success', 'icon' => 'bi-check-circle-fill', 'text' => 'Hoạt động'],
        'locked'  => ['class' => 'ft-badge-danger',  'icon' => 'bi-lock-fill',         'text' => 'Đã khóa'],
        'user'    => ['class' => 'ft-badge-neutral', 'icon' => 'bi-person',            'text' => 'Người tập'],
        'coach'   => ['class' => 'ft-badge-teal',    'icon' => 'bi-award',             'text' => 'Coach/PT'],
        'admin'   => ['class' => 'ft-badge-warning', 'icon' => 'bi-shield-check',      'text' => 'Admin'],
        'success' => ['class' => 'ft-badge-success', 'icon' => 'bi-check-circle',      'text' => 'Tốt'],
        'warning' => ['class' => 'ft-badge-warning', 'icon' => 'bi-exclamation-circle','text' => 'Lưu ý'],
        'danger'  => ['class' => 'ft-badge-danger',  'icon' => 'bi-x-circle',          'text' => 'Cảnh báo'],
        'neutral' => ['class' => 'ft-badge-neutral', 'icon' => 'bi-info-circle',       'text' => 'Thông tin'],
    ];
    $cfg = $map[$type] ?? $map['neutral'];
@endphp

<span {{ $attributes->merge(['class' => 'ft-role-pill ' . $cfg['class']]) }}>
    <i class="bi {{ $cfg['icon'] }}" aria-hidden="true"></i>
    <span>{{ $label ?? $cfg['text'] }}</span>
</span>
