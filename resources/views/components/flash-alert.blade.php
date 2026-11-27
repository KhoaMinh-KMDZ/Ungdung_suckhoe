@php
    $flashMap = [
        'success' => ['class' => 'ft-alert-success', 'icon' => 'bi-check-circle-fill',        'title' => 'Thành công'],
        'status'  => ['class' => 'ft-alert-success', 'icon' => 'bi-check-circle-fill',        'title' => 'Thành công'],
        'error'   => ['class' => 'ft-alert-danger',  'icon' => 'bi-exclamation-octagon-fill', 'title' => 'Không thể thực hiện'],
        'warning' => ['class' => 'ft-alert-warning', 'icon' => 'bi-exclamation-triangle-fill','title' => 'Lưu ý'],
        'info'    => ['class' => 'ft-alert-info',    'icon' => 'bi-info-circle-fill',         'title' => 'Thông báo'],
    ];
@endphp

@foreach ($flashMap as $key => $meta)
    @if (session($key))
        <div class="ft-alert {{ $meta['class'] }} alert-dismissible fade show d-flex align-items-start gap-2 mb-3" role="alert">
            <i class="bi {{ $meta['icon'] }} mt-1 flex-shrink-0" aria-hidden="true"></i>
            <div class="flex-grow-1 small ft-text-wrap">
                <strong class="me-1">{{ $meta['title'] }}:</strong>
                <span>{{ session($key) }}</span>
            </div>
            <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Đóng thông báo"></button>
        </div>
    @endif
@endforeach
