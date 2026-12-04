@php
    $layout = ((auth()->user()->role ?? 'user') === 'coach' && session('workspace_area', 'coach') === 'coach')
        ? 'layouts.coach'
        : 'layouts.app';
@endphp

@extends($layout)

@section('title', $exercise->name . ' – Hướng dẫn tập')
@section('page_title', 'Hướng dẫn bài tập')

@section('content')
<div class="container py-4">
    <div class="mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <a href="{{ route('workout.exercises.index') }}" class="btn btn-sm btn-ft-outline">
            <i class="bi bi-arrow-left me-1"></i>Quay lại thư viện bài tập
        </a>

        @if ($hasPremiumGuide && (auth()->user()->role ?? null) !== \App\Models\User::ROLE_COACH)
            <span class="badge bg-warning text-dark px-3 py-2 fw-semibold">
                <i class="bi bi-star-fill me-1"></i>Hướng dẫn chi tiết Premium đã mở khóa
            </span>
        @elseif (! $hasPremiumGuide)
            <span class="badge bg-light text-secondary border px-3 py-2">
                <i class="bi bi-lock me-1"></i>Chế độ xem cơ bản (Free)
            </span>
        @endif
    </div>

    {{-- Khung thông tin tổng quan bài tập --}}
    <div class="card border-0 shadow-sm overflow-hidden mb-4">
        <div class="row g-0">
            <div class="col-lg-5">
                <img src="{{ $exercise->image ? asset('storage/' . $exercise->image) : asset('images/placeholder-wellness.svg') }}"
                     alt="{{ $exercise->name }}"
                     class="w-100 h-100"
                     style="min-height: 260px; max-height: 360px; object-fit: cover;">
            </div>
            <div class="col-lg-7">
                <div class="card-body p-4 d-flex flex-column h-100">
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle px-2 py-1">
                            {{ $exercise->muscleGroup->name }}
                        </span>
                        <span class="badge bg-secondary-subtle text-secondary-emphasis px-2 py-1">
                            Độ khó: {{ $difficulties[$exercise->difficulty] ?? $exercise->difficulty }}
                        </span>
                    </div>

                    <h1 class="h3 fw-bold mb-2">{{ $exercise->name }}</h1>
                    <p class="text-muted mb-3">{{ $guide['summary'] }}</p>

                    <div class="row g-2 mb-3">
                        <div class="col-sm-6">
                            <div class="p-2 px-3 rounded bg-light border">
                                <div class="small text-muted">Tiêu hao năng lượng</div>
                                <div class="fw-semibold">{{ number_format((float) $exercise->calories_per_min, 2, ',', '.') }} kcal/phút (ước tính)</div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="p-2 px-3 rounded bg-light border">
                                <div class="small text-muted">Dụng cụ cần có</div>
                                <div class="fw-semibold">{{ $exercise->equipment ?: 'Không cần dụng cụ' }}</div>
                            </div>
                        </div>
                    </div>

                    @if ($exercise->instructions)
                        <div class="p-3 rounded bg-success-subtle bg-opacity-25 border border-success-subtle mb-3">
                            <div class="small fw-semibold text-success-emphasis mb-1">
                                <i class="bi bi-lightning-charge me-1"></i>Tóm tắt nhanh
                            </div>
                            <p class="mb-0 small">{{ $exercise->instructions }}</p>
                        </div>
                    @endif

                    <div class="mt-auto d-flex flex-wrap gap-2">
                        @auth
                            <a href="{{ route('workout.logs.create', ['exercise_id' => $exercise->id, 'return_to' => '/workout/exercises/' . $exercise->id]) }}" class="btn btn-ft-primary">
                                <i class="bi bi-plus-circle me-1"></i>Ghi nhận buổi tập này
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-ft-primary">
                                <i class="bi bi-box-arrow-in-right me-1"></i>Đăng nhập để ghi nhật ký tập
                            </a>
                        @endauth

                        @if ($exercise->video_url && in_array(strtolower((string) parse_url($exercise->video_url, PHP_URL_SCHEME)), ['http', 'https'], true))
                            <a href="{{ $exercise->video_url }}" class="btn btn-ft-outline" target="_blank" rel="noopener noreferrer">
                                <i class="bi bi-play-circle me-1"></i>Xem video tham khảo
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Phần mở đầu (Free & Premium đều xem được) --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <h2 class="h5 fw-bold mb-3">
                <i class="bi bi-flag me-2 text-success"></i>Bước chuẩn bị cơ bản
            </h2>
            <ol class="mb-0 ps-3">
                @foreach ($guide['preview_steps'] as $previewStep)
                    <li class="mb-2">{{ $previewStep }}</li>
                @endforeach
            </ol>
        </div>
    </div>

    {{-- Phần hướng dẫn chi tiết (Chỉ mở khóa đầy đủ cho Premium / HLV / Admin) --}}
    @if ($hasPremiumGuide)
        @if (!empty($guide['start_image']) && $exercise->image)
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">
                        <i class="bi bi-images me-2 text-success"></i>Hình ảnh minh họa 2 pha động tác
                    </h2>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="border rounded overflow-hidden h-100 bg-light">
                                <img src="{{ asset('storage/' . $guide['start_image']) }}"
                                     alt="{{ $exercise->name }} – Tư thế chuẩn bị"
                                     class="w-100"
                                     style="height: 240px; object-fit: cover;">
                                <div class="p-2 px-3 small fw-semibold text-dark">
                                    <span class="badge bg-success me-1">Pha 1</span>Tư thế chuẩn bị / bắt đầu
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="border rounded overflow-hidden h-100 bg-light">
                                <img src="{{ asset('storage/' . $exercise->image) }}"
                                     alt="{{ $exercise->name }} – Tư thế thực hiện"
                                     class="w-100"
                                     style="height: 240px; object-fit: cover;">
                                <div class="p-2 px-3 small fw-semibold text-dark">
                                    <span class="badge bg-warning text-dark me-1">Pha 2</span>Tư thế thực hiện / siết cơ
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-3">
                    <i class="bi bi-list-check me-2 text-success"></i>Cách thực hiện chi tiết từng bước
                </h2>
                <div class="d-flex flex-column gap-3">
                    @foreach ($guide['steps'] as $index => $step)
                        <div class="d-flex align-items-start gap-3 p-3 rounded bg-light border">
                            <span class="badge rounded-pill bg-success fs-6 px-3 py-2 flex-shrink-0">{{ $index + 1 }}</span>
                            <p class="mb-0">{{ $step }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold text-success mb-3">
                            <i class="bi bi-check-circle-fill me-2"></i>Nên làm gì &amp; Mẹo kỹ thuật chuẩn
                        </h2>
                        <ul class="mb-0 ps-3">
                            @foreach ($guide['dos'] as $tip)
                                <li class="mb-2">{{ $tip }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold text-danger mb-3">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>Lỗi sai thường gặp cần tránh
                        </h2>
                        <ul class="mb-0 ps-3">
                            @foreach ($guide['mistakes'] as $mistake)
                                <li class="mb-2">{{ $mistake }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="alert alert-warning border-warning-subtle shadow-sm mb-4 d-flex align-items-center gap-3">
            <i class="bi bi-stopwatch fs-3 text-warning-emphasis"></i>
            <div>
                <div class="fw-bold text-dark">Gợi ý số hiệp, nhịp thở &amp; thời gian nghỉ</div>
                <div class="text-dark">{{ $guide['sets_reps'] }}</div>
            </div>
        </div>
    @else
        {{-- Khối khóa Premium cho người dùng Free / Khách --}}
        <div class="card border-warning shadow-sm mb-4" style="background: linear-gradient(135deg, #fffbeb 0%, #ffffff 100%);">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div>
                        <span class="badge bg-warning text-dark mb-2 fw-semibold">
                            <i class="bi bi-star-fill me-1"></i>Nội dung dành cho gói Premium
                        </span>
                        <h2 class="h5 fw-bold mb-2">Mở khóa hướng dẫn tập chi tiết cho {{ $exercise->name }}</h2>
                        <p class="text-muted mb-3">
                            Tài khoản Free chỉ xem được phần giới thiệu và bước chuẩn bị cơ bản. Nâng cấp Premium để xem trọn bộ:
                        </p>
                        <ul class="list-unstyled mb-0 small">
                            <li class="mb-1"><i class="bi bi-lock-fill text-warning me-2"></i>Hình ảnh minh họa 2 pha tư thế (chuẩn bị & thực hiện)</li>
                            <li class="mb-1"><i class="bi bi-lock-fill text-warning me-2"></i>Hướng dẫn chi tiết từng bước từ 1 đến 5 chuẩn kỹ thuật</li>
                            <li class="mb-1"><i class="bi bi-lock-fill text-warning me-2"></i>Danh sách nên làm gì & các lỗi sai dễ gây chấn thương cần tránh</li>
                            <li class="mb-0"><i class="bi bi-lock-fill text-warning me-2"></i>Gợi ý số hiệp, số lần lặp, nhịp thở và thời gian nghỉ phù hợp</li>
                        </ul>
                    </div>

                    <div class="flex-shrink-0">
                        @auth
                            <a href="{{ route('membership.index') }}" class="btn btn-warning fw-semibold text-dark px-4 py-2">
                                <i class="bi bi-star-fill me-1"></i>Nâng cấp gói Premium
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-warning fw-semibold text-dark px-4 py-2">
                                <i class="bi bi-box-arrow-in-right me-1"></i>Đăng nhập để nâng cấp Premium
                            </a>
                        @endauth
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Bài tập liên quan cùng nhóm cơ --}}
    @if ($relatedExercises->isNotEmpty())
        <div class="mt-4">
            <h2 class="h5 fw-bold mb-3">Bài tập cùng nhóm cơ {{ $exercise->muscleGroup->name }}</h2>
            <div class="row g-3">
                @foreach ($relatedExercises as $related)
                    <div class="col-md-4">
                        <div class="card h-100 border-0 shadow-sm overflow-hidden">
                            <a href="{{ route('workout.exercises.show', $related) }}">
                                <img src="{{ $related->image ? asset('storage/' . $related->image) : asset('images/placeholder-wellness.svg') }}"
                                     alt="{{ $related->name }}"
                                     class="card-img-top"
                                     style="height: 140px; object-fit: cover;"
                                     loading="lazy">
                            </a>
                            <div class="card-body d-flex flex-column">
                                <h3 class="h6 fw-bold mb-1">
                                    <a href="{{ route('workout.exercises.show', $related) }}" class="text-decoration-none text-dark">{{ $related->name }}</a>
                                </h3>
                                <p class="small text-muted mb-3">{{ $difficulties[$related->difficulty] ?? $related->difficulty }}</p>
                                <a href="{{ route('workout.exercises.show', $related) }}" class="btn btn-sm btn-ft-outline mt-auto">
                                    Xem hướng dẫn
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
