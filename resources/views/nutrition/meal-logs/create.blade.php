
@extends('layouts.app')

@section('page_title', 'Ghi nhận bữa ăn')

@section('content')
<div class="container-fluid">

    {{-- Tiêu đề trang --}}
    <div class="mb-4">
        <h4 class="fw-bold mb-1">Ghi nhận bữa ăn</h4>
        <p class="text-muted mb-0">
            Thêm thực phẩm đã sử dụng để theo dõi lượng calo và dinh dưỡng hằng ngày.
        </p>
    </div>

    {{-- Biểu mẫu ghi nhận bữa ăn --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            <form action="{{ route('nutrition.meal-logs.store') }}"
                  method="POST">
                @csrf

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

                            @forelse ($foods as $food)
                                <option value="{{ $food->id }}"
                                    {{ old('food_id') == $food->id ? 'selected' : '' }}>
                                    {{ $food->name }}
                                    ({{ $food->category }} - {{ number_format($food->calories, 2) }} kcal/{{ $food->unit }})
                                </option>
                            @empty
                                <option value="" disabled>
                                    Hiện chưa có thực phẩm đang sử dụng.
                                </option>
                            @endforelse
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
                               value="{{ old('log_date', $date) }}"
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
                                {{ old('meal_type') == 'breakfast' ? 'selected' : '' }}>
                                Bữa sáng
                            </option>

                            <option value="lunch"
                                {{ old('meal_type') == 'lunch' ? 'selected' : '' }}>
                                Bữa trưa
                            </option>

                            <option value="dinner"
                                {{ old('meal_type') == 'dinner' ? 'selected' : '' }}>
                                Bữa tối
                            </option>

                            <option value="snack"
                                {{ old('meal_type') == 'snack' ? 'selected' : '' }}>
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
                               value="{{ old('quantity_g') }}"
                               min="0.1"
                               max="999999.9"
                               step="0.1"
                               placeholder="Ví dụ: 150"
                               required>

                        @error('quantity_g')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror

                        <div class="form-text">
                            Nhập khối lượng thực phẩm theo gam hoặc mililit.
                        </div>
                    </div>

                </div>

                {{-- Thông tin hướng dẫn --}}
                <div class="alert alert-info mt-4 mb-0">
                    <i class="bi bi-info-circle me-1"></i>
                    Hệ thống sẽ tự động tính lượng Calo, Protein, Carb và Fat
                    dựa trên thực phẩm và khẩu phần bạn nhập.
                </div>

                {{-- Nút thao tác --}}
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <button type="submit"
                            class="btn btn-ft-primary"
                            {{ $foods->isEmpty() ? 'disabled' : '' }}>
                        <i class="bi bi-check-circle me-1"></i>
                        Lưu nhật ký
                    </button>

                    <a href="{{ route('nutrition.meal-logs.index', ['date' => $date]) }}"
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
