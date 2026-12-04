@extends('layouts.app')

@section('title', $workoutPlan->name)
@section('page_title', $workoutPlan->name)

@section('content')
<a href="{{ route('workout.plans.index') }}" class="btn btn-ft-outline mb-3">
    Quay lại danh sách
</a>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <p class="text-muted mb-2">
            {{ $workoutPlan->coach?->name ?? 'Huấn luyện viên' }}
            · {{ $levels[$workoutPlan->level] ?? $workoutPlan->level }}
            · {{ $workoutPlan->duration_weeks }} tuần
            · {{ $workoutPlan->days->count() }} buổi
        </p>

        @if ($workoutPlan->description)
        <p class="mb-0">{{ $workoutPlan->description }}</p>
        @endif

        @if ($enrollment)
        <p class="text-success fw-semibold mt-3 mb-0">
            Đã bắt đầu ngày {{ $enrollment->started_at->format('d/m/Y') }}
        </p>
        @elseif ($workoutPlan->days->isNotEmpty())
        <form method="POST"
            action="{{ route('workout.plans.start', $workoutPlan) }}"
            class="mt-3">
            @csrf

            <button type="submit" class="btn btn-ft-primary">
                Bắt đầu giáo án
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

<h2 class="h5 mb-3">Lịch tập</h2>

@forelse ($workoutPlan->days as $day)
<section class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <h3 class="h6 mb-3">Buổi {{ $day->day_number }}</h3>

        @if (in_array((int) $day->day_number, $completedDayNumbers, true))
        <p class="text-success fw-semibold">Đã hoàn thành</p>
        @elseif ($enrollment?->status === 'active')
        <form method="POST"
            action="{{ route('workout.plans.days.complete', [$workoutPlan, $day->day_number]) }}"
            class="mb-3">
            @csrf

            <button type="submit" class="btn btn-sm btn-ft-outline">
                Đánh dấu hoàn thành
            </button>
        </form>
        @endif

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Bài tập</th>
                        <th scope="col">Số hiệp</th>
                        <th scope="col">Số lần</th>
                        <th scope="col">Số phút</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($itemsByDay->get($day->day_number, []) as $item)
                    <tr>
                        <td>{{ $item->exercise?->name ?? 'Bài tập' }}</td>
                        <td>{{ $item->sets ?? '—' }}</td>
                        <td>{{ $item->reps ?? '—' }}</td>
                        <td>{{ $item->duration_minutes ?? '—' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4">Buổi này chưa có bài tập.</td>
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
@endsection