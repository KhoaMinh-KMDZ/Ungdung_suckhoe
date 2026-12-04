@extends('layouts.app')

@section('title', 'Giáo án tập luyện')
@section('page_title', 'Giáo án tập luyện')

@section('content')
    {{-- So sánh nhanh Free vs Premium --}}
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3 px-3">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">Miễn phí</span>
                        <span class="fw-semibold small">Giáo án nền tảng</span>
                    </div>
                    <p class="small text-muted mb-0">
                        Lộ trình cơ bản 1–2 tuần dễ bắt đầu, xem bảng lịch tập và đánh dấu tiến độ từng buổi.
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-warning shadow-sm h-100" style="background: linear-gradient(135deg, #fffbeb 0%, #ffffff 100%);">
                <div class="card-body py-3 px-3">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-warning text-dark fw-semibold"><i class="bi bi-star-fill me-1"></i>Premium</span>
                            <span class="fw-semibold small">Giáo án chuyên sâu &amp; nâng cao</span>
                        </div>
                        @if (! $hasPremium)
                            <a href="{{ route('membership.index') }}" class="small fw-semibold text-decoration-none text-warning-emphasis">Nâng cấp →</a>
                        @endif
                    </div>
                    <p class="small text-muted mb-0">
                        Giáo án 4–6 tuần theo mục tiêu (Giảm mỡ / Tăng cơ / Yoga), kèm <strong>ước tính calo từng buổi</strong>, <strong>lời khuyên HLV</strong>, <strong>link hướng dẫn 2 pha</strong> và <strong>ghi nhanh nhật ký</strong>.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <form method="GET" action="{{ route('workout.plans.index') }}"
          class="row g-2 align-items-end mb-4">
        <div class="col-sm-auto">
            <label for="level" class="form-label">Trình độ</label>

            <select id="level" name="level" class="form-select">
                <option value="">Tất cả trình độ</option>

                @foreach ($levels as $value => $label)
                    <option value="{{ $value }}" @selected($level === $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-sm-auto">
            <button type="submit" class="btn btn-ft-primary">Lọc</button>
        </div>
    </form>

    <div class="row g-3">
        @forelse ($plans as $plan)
            <div class="col-md-6 col-xl-4">
                <article class="card h-100 shadow-sm overflow-hidden {{ $plan->is_premium ? 'border-warning' : 'border-0' }}">
                    <div class="position-relative">
                        <img src="{{ $plan->cover_image
                            ? asset('storage/' . $plan->cover_image)
                            : asset('images/placeholder-wellness.svg') }}"
                             alt="{{ $plan->name }}"
                             class="card-img-top object-fit-cover"
                             style="height: 170px;"
                             loading="lazy">

                        <div class="position-absolute top-0 end-0 p-2">
                            @if ($plan->is_premium)
                                <span class="badge bg-warning text-dark shadow-sm px-2 py-1 fw-semibold">
                                    <i class="bi bi-star-fill me-1"></i>Premium
                                </span>
                            @else
                                <span class="badge bg-success shadow-sm px-2 py-1">
                                    Miễn phí
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="card-body d-flex flex-column">
                        <h2 class="h5 fw-bold mb-1">{{ $plan->name }}</h2>

                        <p class="small text-muted mb-2">
                            <i class="bi bi-person-badge me-1"></i>{{ $plan->coach?->name ?? 'Huấn luyện viên' }}
                            · {{ $levels[$plan->level] ?? $plan->level }}
                        </p>

                        <p class="small mb-2">
                            <i class="bi bi-calendar3 me-1 text-success"></i>{{ $plan->duration_weeks }} tuần
                            · {{ $plan->days_count }} buổi tập
                        </p>

                        @if ($plan->description)
                            <p class="small text-muted mb-3">{{ \Illuminate\Support\Str::limit($plan->description, 110) }}</p>
                        @endif

                        @if ($plan->is_premium)
                            <div class="small text-warning-emphasis bg-warning-subtle rounded px-2 py-1 mb-3">
                                <i class="bi bi-fire me-1"></i>Ước tính calo từng buổi · Lời khuyên HLV · Hướng dẫn 2 pha
                            </div>
                        @endif

                        <div class="mt-auto">
                            @if ($plan->is_premium && !$hasPremium)
                                <a href="{{ route('membership.index') }}"
                                   class="btn btn-sm btn-warning fw-semibold text-dark w-100 stretched-link">
                                    <i class="bi bi-lock-fill me-1"></i>Mở khóa với Premium
                                </a>
                            @elseif ($plan->is_premium)
                                <a href="{{ route('workout.plans.show', $plan) }}"
                                   class="btn btn-sm btn-ft-primary w-100 stretched-link">
                                    <i class="bi bi-play-circle me-1"></i>Xem giáo án Premium
                                </a>
                            @else
                                <a href="{{ route('workout.plans.show', $plan) }}"
                                   class="btn btn-sm btn-ft-outline w-100 stretched-link">
                                    Xem chi tiết
                                </a>
                            @endif
                        </div>
                    </div>
                </article>
            </div>
        @empty
            <div class="col">
                <p class="text-muted">Chưa có giáo án phù hợp.</p>
            </div>
        @endforelse
    </div>

    <x-pagination :paginator="$plans" item-label="giáo án" />
@endsection
