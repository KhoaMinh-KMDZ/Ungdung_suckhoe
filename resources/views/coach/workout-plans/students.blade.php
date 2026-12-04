@extends('layouts.coach')

@section('title', 'Học viên - ' . $workoutPlan->name)
@section('page_title', 'Học viên - ' . $workoutPlan->name)

@section('content')
<a href="{{ route('coach.workout-plans.index') }}" class="btn btn-ft-outline mb-3">
    Quay lại giáo án của tôi
</a>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Học viên</th>
                        <th scope="col">Ngày bắt đầu</th>
                        <th scope="col">Buổi đã hoàn thành</th>
                        <th scope="col">Tiến độ</th>
                        <th scope="col">Trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $student)
                    <tr>
                        <td>{{ $student->user->name }}</td>
                        <td>{{ $student->started_at->format('d/m/Y') }}</td>
                        <td>{{ $student->completed_days }}/{{ $student->total_days }}</td>
                        <td>{{ (int) $student->progress_percent }}%</td>
                        <td>{{ $statuses[$student->status] ?? $student->status }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-muted">
                            Giáo án này chưa có học viên đăng ký.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$students" item-label="học viên" />
    </div>
</div>
@endsection