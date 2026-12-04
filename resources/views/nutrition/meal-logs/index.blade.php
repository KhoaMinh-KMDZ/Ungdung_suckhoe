@extends('layouts.app')

@section('page_title', 'Nhật ký ăn uống')

@section('content')
<div class="container-fluid">

    {{-- Tiêu đề trang --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Nhật ký ăn uống</h4>
            <p class="text-muted mb-0">
                Theo dõi các bữa ăn và lượng dinh dưỡng đã tiêu thụ.
            </p>
        </div>

        <a href="{{ route('nutrition.meal-logs.create', ['date' => $date]) }}"
            class="btn btn-ft-primary">
            <i class="bi bi-plus-circle me-1"></i>
            Ghi nhận bữa ăn
        </a>
    </div>

    {{-- Chọn ngày xem nhật ký --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form action="{{ route('nutrition.meal-logs.index') }}"
                method="GET"
                class="row g-3 align-items-end">

                <div class="col-md-4">
                    <label for="date" class="form-label fw-semibold">
                        Ngày xem nhật ký
                    </label>

                    <input type="date"
                        name="date"
                        id="date"
                        class="form-control @error('date') is-invalid @enderror"
                        value="{{ $date }}" min="1000-01-01"
                        max="{{ today()->toDateString() }}">
                    @error('date')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-auto">
                    <button type="submit" class="btn btn-ft-primary">
                        <i class="bi bi-search me-1"></i>
                        Xem nhật ký
                    </button>

                    <a href="{{ route('nutrition.meal-logs.index') }}"
                        class="btn btn-ft-outline">
                        Hôm nay
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- Tổng dinh dưỡng trong ngày --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">

            <h5 class="fw-bold mb-1">Tổng dinh dưỡng trong ngày</h5>

            <p class="text-muted small mb-3">
                Ngày {{ \Carbon\Carbon::parse($date)->format('d/m/Y') }}
            </p>

            <div class="row g-3">

                <div class="col-6 col-lg-3">
                    <div class="p-3 rounded bg-light h-100">
                        <div class="text-muted small mb-2">Tổng Calo</div>
                        <h4 class="fw-bold mb-0">
                            {{ number_format($nutritionSummary['daily_totals']['calories'], 2) }}
                        </h4>
                        <small class="text-muted">
                            kcal
                            @if ($targetCalories !== null)
                                / {{ number_format($targetCalories, 0, ',', '.') }} kcal (mục tiêu hiện tại)
                            @endif
                        </small>
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <div class="p-3 rounded bg-light h-100">
                        <div class="text-muted small mb-2">Protein</div>
                        <h4 class="fw-bold mb-0">
                            {{ number_format($nutritionSummary['daily_totals']['protein'], 2) }}
                        </h4>
                        <small class="text-muted">gram</small>
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <div class="p-3 rounded bg-light h-100">
                        <div class="text-muted small mb-2">Carb</div>
                        <h4 class="fw-bold mb-0">
                            {{ number_format($nutritionSummary['daily_totals']['carb'], 2) }}
                        </h4>
                        <small class="text-muted">gram</small>
                    </div>
                </div>

                <div class="col-6 col-lg-3">
                    <div class="p-3 rounded bg-light h-100">
                        <div class="text-muted small mb-2">Fat</div>
                        <h4 class="fw-bold mb-0">
                            {{ number_format($nutritionSummary['daily_totals']['fat'], 2) }}
                        </h4>
                        <small class="text-muted">gram</small>
                    </div>
                </div>

            </div>
        </div>
    </div>

    {{-- Thống kê dinh dưỡng theo từng bữa --}}
    <div class="mb-4">
        <h5 class="fw-bold mb-3">Dinh dưỡng theo từng bữa</h5>

        <div class="row g-3">
            @foreach ($nutritionSummary['meals'] as $meal)
            <div class="col-12 col-md-6 col-xl-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">

                        <h6 class="fw-bold mb-1">
                            {{ $meal['label'] }}
                        </h6>

                        <p class="text-muted small mb-3">
                            {{ $meal['items_count'] }} thực phẩm
                        </p>

                        <div class="mb-2">
                            <span class="text-muted small">Calo</span>
                            <div class="fw-bold">
                                {{ number_format($meal['calories'], 2) }} kcal
                            </div>
                        </div>

                        <div class="d-flex justify-content-between small mb-1">
                            <span>Protein</span>
                            <strong>{{ number_format($meal['protein'], 2) }}g</strong>
                        </div>

                        <div class="d-flex justify-content-between small mb-1">
                            <span>Carb</span>
                            <strong>{{ number_format($meal['carb'], 2) }}g</strong>
                        </div>

                        <div class="d-flex justify-content-between small">
                            <span>Fat</span>
                            <strong>{{ number_format($meal['fat'], 2) }}g</strong>
                        </div>

                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    {{-- Danh sách nhật ký ăn uống --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0">Danh sách bữa ăn</h5>

                <span class="text-muted">
                    Tổng số: {{ $mealLogs->total() }} nhật ký
                </span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Ngày</th>
                            <th>Bữa ăn</th>
                            <th>Thực phẩm</th>
                            <th>Khẩu phần</th>
                            <th>Calo</th>
                            <th>Protein</th>
                            <th>Carb</th>
                            <th>Fat</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($mealLogs as $mealLog)
                        <tr>
                            {{-- Ngày ghi nhận --}}
                            <td>
                                {{ $mealLog->log_date->format('d/m/Y') }}
                            </td>

                            {{-- Loại bữa ăn --}}
                            <td>
                                @switch($mealLog->meal_type)
                                @case('breakfast')
                                Bữa sáng
                                @break

                                @case('lunch')
                                Bữa trưa
                                @break

                                @case('dinner')
                                Bữa tối
                                @break

                                @case('snack')
                                Bữa phụ
                                @break
                                @endswitch
                            </td>

                            {{-- Tên thực phẩm --}}
                            <td class="fw-semibold">
                                {{ $mealLog->food->name ?? 'Không xác định' }}
                            </td>

                            {{-- Khẩu phần --}}
                            <td>
                                {{ number_format($mealLog->quantity_g, 1) }}
                                {{ $mealLog->unit_at_log === '100ml' ? 'ml' : 'g' }}
                            </td>

                            {{-- Giá trị dinh dưỡng --}}
                            <td>
                                {{ number_format($mealLog->calories, 2) }} kcal
                            </td>

                            <td>
                                {{ number_format($mealLog->protein, 2) }}g
                            </td>

                            <td>
                                {{ number_format($mealLog->carb, 2) }}g
                            </td>

                            <td>
                                {{ number_format($mealLog->fat, 2) }}g
                            </td>
                            {{-- Các thao tác trên nhật ký --}}
                            <td>
                                <div class="d-flex gap-2">

                                    {{-- Nút chỉnh sửa nhật ký --}}
                                    <a href="{{ route('nutrition.meal-logs.edit', $mealLog->id) }}"
                                        class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil-square me-1"></i>
                                        Sửa
                                    </a>

                                    {{-- Nút xóa nhật ký --}}
                                    <form action="{{ route('nutrition.meal-logs.destroy', $mealLog->id) }}"
                                        method="POST"
                                        onsubmit="return confirm('Bạn có chắc chắn muốn xóa nhật ký ăn uống này?');">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-trash me-1"></i>
                                            Xóa
                                        </button>
                                    </form>

                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">
                                Chưa có nhật ký ăn uống.
                                Hãy ghi nhận bữa ăn đầu tiên của bạn.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Phân trang --}}
            <div class="mt-3">
                {{ $mealLogs->links() }}
            </div>

        </div>
    </div>
</div>
@endsection