@extends('layouts.app')

@section('page_title', 'Theo dõi uống nước')

@section('content')
<div class="container-fluid">

    {{-- Tiêu đề trang --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Theo dõi uống nước</h4>
            <p class="text-muted mb-0">
                Theo dõi lượng nước đã uống và duy trì thói quen bổ sung nước mỗi ngày.
            </p>
        </div>

        <a href="{{ route('nutrition.water-logs.create', ['date' => $date]) }}"
            class="btn btn-ft-primary">
            <i class="bi bi-plus-circle me-1"></i>
            Ghi nhận uống nước
        </a>
    </div>

    <form action="{{ route('nutrition.water-logs.index') }}" method="GET" class="row g-2 align-items-end mb-4">
        <div class="col-sm-auto">
            <label for="water-date" class="form-label fw-semibold">Ngày xem nhật ký</label>
            <input id="water-date" class="form-control @error('date') is-invalid @enderror"
                type="date" name="date" value="{{ $date }}" min="1000-01-01" max="{{ $today }}">
            @error('date')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-ft-primary">Xem nhật ký</button>
            <a href="{{ route('nutrition.water-logs.index') }}" class="btn btn-ft-outline">Hôm nay</a>
        </div>
    </form>

    {{-- Tổng quan lượng nước trong ngày --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <h5 class="fw-bold mb-1">Lượng nước trong ngày</h5>
                    <p class="text-muted small mb-0">
                        Ngày {{ \Carbon\Carbon::parse($date)->format('d/m/Y') }}
                    </p>
                </div>

                <i class="bi bi-droplet-half fs-2 text-primary"></i>
            </div>

            <div class="row align-items-center g-4">

                {{-- Tổng lượng nước --}}
                <div class="col-md-5">
                    <div class="d-flex align-items-baseline gap-2">
                        <h2 class="fw-bold mb-0">
                            {{ number_format($dailyTotal) }}
                        </h2>
                        <span class="text-muted">ml đã uống</span>
                    </div>

                    <div class="text-muted small mt-2">
                        Mục tiêu:

                        @if ($waterGoal !== null)
                        <strong>
                            {{ number_format((int) $waterGoal) }} ml
                        </strong>
                        @else
                        Chưa thiết lập
                        @endif
                    </div>
                </div>

                {{-- Tiến độ mục tiêu --}}
                <div class="col-md-7">

                    @if ($waterGoal !== null && (int) $waterGoal > 0)

                    @php
                    $progressWidth = min(max((float) $waterProgress, 0), 100);
                    @endphp

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-semibold">Tiến độ uống nước</span>
                        <span class="fw-bold">
                            {{ number_format((float) $waterProgress, 1) }}%
                        </span>
                    </div>

                    <div class="progress"
                        role="progressbar"
                        aria-label="Tiến độ uống nước"
                        aria-valuenow="{{ $progressWidth }}"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        style="height: 14px;">

                        <div class="progress-bar"
                            style="width: {{ $progressWidth }}%">
                        </div>
                    </div>

                    <p class="text-muted small mt-2 mb-0">
                        @if ($waterProgress < 100)
                            Bạn còn
                            {{ number_format(max((int) $waterGoal - $dailyTotal, 0)) }}
                            ml để đạt mục tiêu.
                            @else
                            Bạn đã đạt hoặc vượt mục tiêu uống nước trong ngày.
                            @endif
                            </p>

                            @else

                            <div class="alert alert-info mb-0">
                                <i class="bi bi-info-circle me-1"></i>
                                Bạn chưa thiết lập mục tiêu uống nước.
                                Hãy cập nhật mục tiêu trong hồ sơ sức khỏe.
                                <div class="mt-2">
                                    <a href="{{ route('health.profile.edit') }}">
                                        Cập nhật hồ sơ sức khỏe
                                    </a>
                                </div>
                            </div>

                            @endif

                </div>
            </div>

        </div>
    </div>

    {{-- Ghi nhận lượng nước nhanh --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">

            <h5 class="fw-bold mb-1">Bổ sung nước nhanh</h5>
            <p class="text-muted small mb-3">
                Chọn lượng nước đã uống để ghi nhận trong hôm nay.
            </p>

            <div class="d-flex flex-wrap gap-2 mb-4">

                {{-- Thêm nhanh 200ml --}}
                <form action="{{ route('nutrition.water-logs.store') }}"
                    method="POST">
                    @csrf
                    <input type="hidden" name="log_date" value="{{ $date }}">
                    <input type="hidden" name="amount_ml" value="200">

                    <button type="submit" class="btn btn-outline-primary">
                        <i class="bi bi-droplet me-1"></i>
                        +200ml
                    </button>
                </form>

                {{-- Thêm nhanh 250ml --}}
                <form action="{{ route('nutrition.water-logs.store') }}"
                    method="POST">
                    @csrf
                    <input type="hidden" name="log_date" value="{{ $date }}">
                    <input type="hidden" name="amount_ml" value="250">

                    <button type="submit" class="btn btn-outline-primary">
                        <i class="bi bi-droplet me-1"></i>
                        +250ml
                    </button>
                </form>

                {{-- Thêm nhanh 500ml --}}
                <form action="{{ route('nutrition.water-logs.store') }}"
                    method="POST">
                    @csrf
                    <input type="hidden" name="log_date" value="{{ $date }}">
                    <input type="hidden" name="amount_ml" value="500">

                    <button type="submit" class="btn btn-outline-primary">
                        <i class="bi bi-droplet-half me-1"></i>
                        +500ml
                    </button>
                </form>

            </div>

            <hr>

            {{-- Nhập lượng nước tùy chỉnh --}}
            <form action="{{ route('nutrition.water-logs.store') }}"
                method="POST">
                @csrf

                <input type="hidden" name="log_date" value="{{ $date }}">

                <label for="quick_amount_ml" class="form-label fw-semibold">
                    Nhập lượng nước tùy chỉnh (ml)
                </label>

                <div class="row g-2">
                    <div class="col-12 col-md-5">
                        <input type="number"
                            name="amount_ml"
                            id="quick_amount_ml"
                            class="form-control"
                            min="1"
                            max="4294967295"
                            step="1"
                            placeholder="Ví dụ: 350"
                            required>
                    </div>

                    <div class="col-auto">
                        <button type="submit" class="btn btn-ft-primary">
                            <i class="bi bi-plus-circle me-1"></i>
                            Ghi nhận nước
                        </button>
                    </div>
                </div>
            </form>

        </div>
    </div>

    {{-- Danh sách nhật ký uống nước --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="fw-bold mb-1">Nhật ký uống nước trong ngày</h5>
                    <p class="text-muted small mb-0">
                        Danh sách các lần ghi nhận lượng nước đã uống.
                    </p>
                </div>

                <span class="text-muted">
                    Tổng số: {{ $waterLogs->total() }} nhật ký
                </span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>Ngày ghi nhận</th>
                            <th>Lượng nước</th>
                            <th>Thời gian tạo</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($waterLogs as $waterLog)

                        <tr>
                            {{-- Ngày ghi nhận --}}
                            <td>
                                {{ $waterLog->log_date->format('d/m/Y') }}
                            </td>

                            {{-- Lượng nước --}}
                            <td class="fw-semibold">
                                {{ number_format($waterLog->amount_ml) }} ml
                            </td>

                            {{-- Thời gian tạo --}}
                            <td>
                                {{ $waterLog->created_at?->format('H:i d/m/Y') ?? 'Không xác định' }}
                            </td>

                            {{-- Các thao tác --}}
                            <td>
                                <div class="d-flex gap-2">

                                    {{-- Nút chỉnh sửa --}}
                                    <a href="{{ route('nutrition.water-logs.edit', $waterLog->id) }}"
                                        class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil-square me-1"></i>
                                        Sửa
                                    </a>

                                    {{-- Nút xóa --}}
                                    <form action="{{ route('nutrition.water-logs.destroy', $waterLog->id) }}"
                                        method="POST"
                                        onsubmit="return confirm('Bạn có chắc chắn muốn xóa nhật ký uống nước này?');">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                            class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-trash me-1"></i>
                                            Xóa
                                        </button>
                                    </form>

                                </div>
                            </td>
                        </tr>

                        @empty

                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">
                                Chưa có nhật ký uống nước.
                                <div class="mt-2">
                                    <a href="{{ route('nutrition.water-logs.create', ['date' => $date]) }}">
                                        Ghi nhận lượng nước đầu tiên
                                    </a>
                                </div>
                            </td>
                        </tr>

                        @endforelse
                    </tbody>

                </table>
            </div>

            {{-- Phân trang --}}
            <div class="mt-3">
                {{ $waterLogs->links() }}
            </div>

        </div>
    </div>

</div>
@endsection