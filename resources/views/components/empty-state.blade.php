@props([
    'icon' => 'bi-inbox',
    'title' => 'Chưa có dữ liệu',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'ft-empty']) }}>
    <div class="mx-auto mb-2 d-inline-flex align-items-center justify-content-center rounded-circle ft-badge-success"
         style="width: 52px; height: 52px; font-size: 1.35rem;"
         aria-hidden="true">
        <i class="bi {{ $icon }}"></i>
    </div>
    <h3 class="h6 fw-bold mb-1">{{ $title }}</h3>
    @if ($description)
        <p class="small text-muted mb-3 mx-auto" style="max-width: 440px;">{{ $description }}</p>
    @endif
    @if (trim($slot) !== '')
        <div>{{ $slot }}</div>
    @endif
</div>
