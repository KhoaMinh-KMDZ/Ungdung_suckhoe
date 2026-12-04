@extends('layouts.app')

@section('title', 'Nhật ký tập luyện')
@section('page_title', 'Nhật ký tập luyện')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <a href="{{ route('workout.logs.create') }}" class="btn btn-ft-primary mb-3">Ghi buổi tập</a>

        <form method="GET" action="{{ route('workout.logs.index') }}" class="row g-2 align-items-end mb-4">
            <div class="col-sm-auto">
                <label for="date" class="form-label">Ngày tập</label>
                <input type="date" id="date" name="date" class="form-control" value="{{ $date }}">
            </div>

            <div class="col-sm-auto">
                <label for="period" class="form-label">Khoảng xem</label>
                <select id="period" name="period" class="form-select">
                    <option value="day" @selected($period === 'day')>Theo ngày</option>
                    <option value="week" @selected($period === 'week')>Theo tuần</option>
                </select>
            </div>

            <div class="col-sm-auto">
                <button type="submit" class="btn btn-ft-primary">Xem nhật ký</button>
            </div>
        </form>

        <h2 class="h5">{{ $from->format('d/m/Y') }}{{ $period === 'week' ? ' – ' . $to->format('d/m/Y') : '' }}</h2>
        <p class="mb-3">
            <strong>{{ $totals->total_minutes }} phút tập</strong> ·
            <strong>{{ number_format((float) $totals->total_calories, 2, ',', '.') }} kcal đốt (ước tính)</strong>
        </p>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Ngày tập</th>
                        <th>Bài tập</th>
                        <th>Số phút</th>
                        <th>Số hiệp</th>
                        <th>Số lần</th>
                        <th>Kcal đốt</th>
                        <th>Ghi chú</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td>{{ $log->log_date->format('d/m/Y') }}</td>
                            <td>{{ $log->exercise->name }}</td>
                            <td>{{ $log->duration_minutes }}</td>
                            <td>{{ $log->sets ?? '—' }}</td>
                            <td>{{ $log->reps ?? '—' }}</td>
                            <td>{{ number_format((float) $log->calories_burned, 2, ',', '.') }}</td>
                            <td>{{ $log->note ?? '—' }}</td>
                            <td>
                                <a href="{{ route('workout.logs.edit', $log) }}" class="btn btn-sm btn-ft-outline">Sửa</a>
                                <button type="button" class="btn btn-sm btn-outline-danger" data-confirm-trigger data-action="{{ route('workout.logs.destroy', $log) }}" data-method="DELETE" data-title="Xác nhận xóa buổi tập">Xóa</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-muted">Chưa có buổi tập trong khoảng này.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$logs" item-label="buổi tập" />
    </div>
</div>
@endsection