@extends('layouts.app')

@section('page_title', 'Chỉnh sửa nhật ký ăn uống')

@section('content')
<div class="container-fluid">

    {{-- Tiêu đề trang --}}
    <div class="mb-4">
        <h4 class="fw-bold mb-1">Chỉnh sửa nhật ký ăn uống</h4>
        <p class="text-muted mb-0">
            Cập nhật thông tin bữa ăn và khẩu phần thực phẩm.
        </p>
    </div>

    {{-- Biểu mẫu chỉnh sửa --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            {{-- Thông báo khi thực phẩm cũ đã ngừng sử dụng --}}
            @if ($mealLog->food && !$mealLog->food->is_active)
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle me-1"></i>
                    Thực phẩm "{{ $mealLog->food->name }}" đã ngừng sử dụng.
                    Bạn cần chọn một thực phẩm đang hoạt động nếu muốn lưu thay đổi.
                </div>
            @endif

            <form action="{{ route('nutrition.meal-logs.update', $mealLog->id) }}"
                  method="POST">
                @csrf
                @method('PUT')

                <div class="row g-3">

                    {{-- Chọn thực phẩm --}}
                    <div class="col-md-12">
                        <label for="food_id" class="form-label fw-semibold">
                            Thực phẩm <span class="text-danger">*</span>
                        </label>

                        <select name="food_id"
                                id="food_id"
                                class="form-select @error('food_id') is-invalid @enderror"
                                required>

                            <option value="">-- Chọn thực phẩm --</option>

                            {{-- Thông báo nếu thực phẩm cũ đã ngừng sử dụng --}}
                            @if ($mealLog->food && !$mealLog->food->is_active)
                                <option value="" disabled selected>
                                    {{ $mealLog->food->name }} (Đã ngừng sử dụng)
                                </option>
                            @endif

                            {{-- Chỉ hiển thị thực phẩm đang hoạt động --}}
                            @foreach ($foods as $food)
                                <option value="{{ $food->id }}"
                                    {{ old('food_id', $mealLog->food?->is_active ? $mealLog->food_id : '') == $food->id ? 'selected' : '' }}>
                                    {{ $food->name }}
                                    ({{ $food->category }} - {{ number_format($food->calories, 2) }} kcal/{{ $food->unit }})
                                </option>
                            @endforeach
                        </select>

                        @error('food_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Ngày ghi nhận --}}
                    <div class="col-md-6">
                        <label for="log_date" class="form-label fw-semibold">
                            Ngày ghi nhận <span class="text-danger">*</span>
                        </label>

                        <input type="date"
                               name="log_date"
                               id="log_date"
                               class="form-control @error('log_date') is-invalid @enderror"
                               value="{{ old('log_date', $mealLog->log_date->format('Y-m-d')) }}"
                               max="{{ now()->toDateString() }}"
                               required>

                        @error('log_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Loại bữa ăn --}}
                    <div class="col-md-6">
                        <label for="meal_type" class="form-label fw-semibold">
                            Loại bữa ăn <span class="text-danger">*</span>
                        </label>

                        <select name="meal_type"
                                id="meal_type"
                                class="form-select @error('meal_type') is-invalid @enderror"
                                required>

                            <option value="">-- Chọn bữa ăn --</option>

                            <option value="breakfast"
                                {{ old('meal_type', $mealLog->meal_type) == 'breakfast' ? 'selected' : '' }}>
                                Bữa sáng
                            </option>

                            <option value="lunch"
                                {{ old('meal_type', $mealLog->meal_type) == 'lunch' ? 'selected' : '' }}>
                                Bữa trưa
                            </option>

                            <option value="dinner"
                                {{ old('meal_type', $mealLog->meal_type) == 'dinner' ? 'selected' : '' }}>
                                Bữa tối
                            </option>

                            <option value="snack"
                                {{ old('meal_type', $mealLog->meal_type) == 'snack' ? 'selected' : '' }}>
                                Bữa phụ
                            </option>
                        </select>

                        @error('meal_type')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Khẩu phần --}}
                    <div class="col-md-6">
                        <label for="quantity_g" class="form-label fw-semibold">
                            Khẩu phần (g hoặc ml) <span class="text-danger">*</span>
                        </label>

                        <input type="number"
                               name="quantity_g"
                               id="quantity_g"
                               class="form-control @error('quantity_g') is-invalid @enderror"
                               value="{{ old('quantity_g', $mealLog->quantity_g) }}"
                               min="0.1"
                               max="999999.9"
                               step="0.1"
                               required>

                        @error('quantity_g')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror

                        <div class="form-text">
                            Nhập khối lượng thực phẩm theo gam hoặc mililit.
                        </div>
                    </div>

                </div>

                {{-- Thông tin dinh dưỡng hiện tại --}}
                <div class="alert alert-info mt-4 mb-0">
                    <i class="bi bi-info-circle me-1"></i>
                    Khi lưu thay đổi, hệ thống sẽ tính lại Calo, Protein,
                    Carb và Fat theo thực phẩm và khẩu phần mới.
                </div>

                {{-- Nút thao tác --}}
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <button type="submit" class="btn btn-ft-primary">
                        <i class="bi bi-check-circle me-1"></i>
                        Lưu thay đổi
                    </button>

                    <a href="{{ route('nutrition.meal-logs.index') }}"
                       class="btn btn-ft-outline">
                        <i class="bi bi-arrow-left me-1"></i>
                        Quay lại
                    </a>
                </div>

            </form>
        </div>
    </div>
</div>
@endsection