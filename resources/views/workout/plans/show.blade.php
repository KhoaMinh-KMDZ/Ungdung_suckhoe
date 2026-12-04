@extends('layouts.app')

@section('title', $workoutPlan->name)
@section('page_title', $workoutPlan->name)

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <a href="{{ route('workout.plans.index') }}" class="btn btn-sm btn-ft-outline">
        <i class="bi bi-arrow-left me-1"></i>Quay lại danh sách
    </a>

    @if ($workoutPlan->is_premium)
        <span class="badge bg-warning text-dark px-3 py-2 fw-semibold">
            <i class="bi bi-star-fill me-1"></i>Giáo án Premium chuyên sâu
        </span>
    @else
        <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle px-3 py-2">
            Giáo án miễn phí
        </span>
    @endif
</div>

<div class="card {{ $workoutPlan->is_premium ? 'border-warning' : 'border-0' }} shadow-sm mb-4">
    <div class="card-body p-4">
        <h1 class="h4 fw-bold mb-2">{{ $workoutPlan->name }}</h1>
        <p class="text-muted mb-2">
            {{ $workoutPlan->coach?->name ?? 'Huấn luyện viên' }}
            · {{ $levels[$workoutPlan->level] ?? $workoutPlan->level }}
            · {{ $workoutPlan->duration_weeks }} tuần
            · {{ $workoutPlan->days->count() }} buổi
        </p>

        @if ($workoutPlan->description)
            <p class="mb-3">{{ $workoutPlan->description }}</p>
        @endif

        {{-- Khối thống kê chuyên sâu chỉ hiển thị ở Giáo án Premium --}}
        @if ($workoutPlan->is_premium)
            <div class="row g-2 mb-3">
                <div class="col-sm-4">
                    <div class="p-3 rounded bg-warning-subtle bg-opacity-50 border border-warning-subtle">
                        <div class="small text-muted">Thời lượng trung bình</div>
                        <div class="fw-bold fs-5 text-dark">~{{ $planTotals['avg_minutes'] }} phút/buổi</div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="p-3 rounded bg-warning-subtle bg-opacity-50 border border-warning-subtle">
                        <div class="small text-muted">Tổng calo đốt ước tính</div>
                        <div class="fw-bold fs-5 text-dark">~{{ number_format($planTotals['calories'], 0, ',', '.') }} kcal</div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="p-3 rounded bg-warning-subtle bg-opacity-50 border border-warning-subtle">
                        <div class="small text-muted">Quyền lợi đi kèm</div>
                        <div class="fw-semibold small text-dark mt-1">Lời khuyên HLV · Hướng dẫn 2 pha · Ghi nhật ký 1 chạm</div>
                    </div>
                </div>
            </div>
        @endif

        @if ($enrollment)
            <p class="text-success fw-semibold mt-3 mb-0">
                <i class="bi bi-check-circle-fill me-1"></i>Đã bắt đầu ngày {{ $enrollment->started_at->format('d/m/Y') }}
            </p>
        @elseif ($workoutPlan->days->isNotEmpty())
            <form method="POST"
                  action="{{ route('workout.plans.start', $workoutPlan) }}"
                  class="mt-3">
                @csrf

                <button type="submit" class="btn btn-ft-primary">
                    <i class="bi bi-play-fill me-1"></i>Bắt đầu giáo án
                </button>
            </form>
        @endif

        @if ($progress)
            <div class="mt-3">
                <p class="mb-1">
                    <strong>Tiến độ</strong>
                    {{ $progress->completed_days }}/{{ $progress->total_days }} buổi
                    · {{ (int) $progress->progress_percent }}%
                </p>

                <progress class="w-100"
                          max="100"
                          value="{{ (int) $progress->progress_percent }}"
                          aria-label="Tiến độ giáo án"></progress>
            </div>
        @endif
    </div>
</div>

<h2 class="h5 fw-bold mb-3">Lịch tập</h2>

@forelse ($workoutPlan->days as $day)
    @php
        $stat = $dayStats[(int) $day->day_number] ?? ['minutes' => 0, 'calories' => 0, 'groups' => [], 'coach_tip' => ''];
    @endphp
    <section id="day-{{ $day->day_number }}" class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <h3 class="h6 fw-bold mb-0">Buổi {{ $day->day_number }}</h3>
                    @if ($workoutPlan->is_premium)
                        <span class="badge bg-light text-dark border">
                            <i class="bi bi-clock me-1 text-success"></i>~{{ $stat['minutes'] }} phút
                        </span>
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                            <i class="bi bi-fire me-1"></i>~{{ number_format($stat['calories'], 0, ',', '.') }} kcal (ước tính)
                        </span>
                    @endif
                </div>

                @if (in_array((int) $day->day_number, $completedDayNumbers, true))
                    <span class="text-success fw-semibold small">
                        <i class="bi bi-check-circle-fill me-1"></i>Đã hoàn thành
                    </span>
                @elseif ($enrollment?->status === 'active')
                    <form method="POST"
                          action="{{ route('workout.plans.days.complete', [$workoutPlan, $day->day_number]) }}"
                          class="m-0">
                        @csrf

                        <button type="submit" class="btn btn-sm btn-ft-outline">
                            Đánh dấu hoàn thành
                        </button>
                    </form>
                @endif
            </div>

            @if ($workoutPlan->is_premium && !empty($stat['coach_tip']))
                <div class="p-2 px-3 rounded bg-success-subtle bg-opacity-25 border border-success-subtle small mb-3">
                    <strong class="text-success-emphasis"><i class="bi bi-chat-left-quote me-1"></i>Lời khuyên HLV cho buổi {{ $day->day_number }}:</strong>
                    <span class="text-dark">{{ $stat['coach_tip'] }}</span>
                </div>
            @endif

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Bài tập</th>
                            <th scope="col">Số hiệp</th>
                            <th scope="col">Số lần</th>
                            <th scope="col">Số phút</th>
                            @if ($workoutPlan->is_premium)
                                <th scope="col" class="text-end">Thao tác</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($itemsByDay->get($day->day_number, []) as $item)
                            <tr>
                                <td>
                                    @if ($workoutPlan->is_premium && $item->exercise)
                                        <a href="{{ route('workout.exercises.show', $item->exercise) }}"
                                           class="fw-semibold text-decoration-none text-dark">
                                            {{ $item->exercise->name }}
                                        </a>
                                        <a href="{{ route('workout.exercises.show', $item->exercise) }}"
                                           class="badge bg-success-subtle text-success-emphasis text-decoration-none ms-1">
                                            Hướng dẫn 2 pha
                                        </a>
                                    @else
                                        {{ $item->exercise?->name ?? 'Bài tập' }}
                                    @endif
                                </td>
                                <td>{{ $item->sets ?? '—' }}</td>
                                <td>{{ $item->reps ?? '—' }}</td>
                                <td>{{ $item->duration_minutes ?? '—' }}</td>
                                @if ($workoutPlan->is_premium)
                                    <td class="text-end text-nowrap">
                                        @if ($item->exercise)
                                            @php
                                                $quickLogParams = array_filter([
                                                    'exercise_id' => $item->exercise->id,
                                                    'duration_minutes' => $item->duration_minutes,
                                                    'sets' => $item->sets,
                                                    'reps' => $item->reps,
                                                    'return_to' => '/workout/plans/' . $workoutPlan->id . '#day-' . $day->day_number,
                                                ], fn ($v) => $v !== null && $v !== '');
                                            @endphp
                                            <a href="{{ route('workout.logs.create', $quickLogParams) }}"
                                               class="btn btn-sm btn-ft-outline">
                                                <i class="bi bi-journal-plus me-1"></i>Ghi nhật ký
                                            </a>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $workoutPlan->is_premium ? 5 : 4 }}">Buổi này chưa có bài tập.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
@empty
    <p class="text-muted">Giáo án này chưa có lịch tập.</p>
@endforelse

@if (! $workoutPlan->is_premium && ! $hasPremium)
    <div class="card border-warning shadow-sm mt-4" style="background: linear-gradient(135deg, #fffbeb 0%, #ffffff 100%);">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <div class="fw-bold mb-1"><i class="bi bi-star-fill text-warning me-1"></i>Muốn có thêm ước tính calo từng buổi, lời khuyên HLV và mở trực tiếp hướng dẫn 2 pha?</div>
                <p class="small text-muted mb-0">Nâng cấp gói Premium để mở khóa toàn bộ giáo án chuyên sâu Giảm mỡ HIIT, Tăng cơ Push–Pull–Legs và Yoga phục hồi.</p>
            </div>
            <a href="{{ route('membership.index') }}" class="btn btn-sm btn-warning fw-semibold text-dark">
                Xem gói Premium
            </a>
        </div>
    </div>
@endif
@endsection
