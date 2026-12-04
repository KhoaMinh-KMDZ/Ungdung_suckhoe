@extends('layouts.app')

@section('page_title', 'Chỉnh sửa nhật ký uống nước')

@section('content')
<div class="container-fluid">

    {{-- Tiêu đề trang --}}
    <div class="mb-4">
        <h4 class="fw-bold mb-1">Chỉnh sửa nhật ký uống nước</h4>
        <p class="text-muted mb-0">
            Cập nhật ngày ghi nhận và lượng nước đã uống.
        </p>
    </div>

    {{-- Biểu mẫu chỉnh sửa --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            <form action="{{ route('nutrition.water-logs.update', $waterLog->id) }}"
                  method="POST">
                @csrf
                @method('PUT')

                <div class="row g-3">

                    {{-- Ngày ghi nhận --}}
                    <div class="col-md-6">
                        <label for="log_date" class="form-label fw-semibold">
                            Ngày ghi nhận <span class="text-danger">*</span>
                        </label>

                        <input type="date"
                               name="log_date"
                               id="log_date"
                               class="form-control @error('log_date') is-invalid @enderror"
                               value="{{ old('log_date', $waterLog->log_date->format('Y-m-d')) }}"
                               max="{{ now('Asia/Ho_Chi_Minh')->toDateString() }}"
                               required>

                        @error('log_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Lượng nước --}}
                    <div class="col-md-6">
                        <label for="amount_ml" class="form-label fw-semibold">
                            Lượng nước đã uống (ml)
                            <span class="text-danger">*</span>
                        </label>

                        <input type="number"
                               name="amount_ml"
                               id="amount_ml"
                               class="form-control @error('amount_ml') is-invalid @enderror"
                               value="{{ old('amount_ml', $waterLog->amount_ml) }}"
                               min="1"
                               max="4294967295"
                               step="1"
                               required>

                        @error('amount_ml')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror

                        <div class="form-text">
                            Nhập lượng nước theo đơn vị mililit (ml).
                        </div>
                    </div>

                </div>

                {{-- Thông tin hướng dẫn --}}
                <div class="alert alert-info mt-4 mb-0">
                    <i class="bi bi-info-circle me-1"></i>
                    Sau khi lưu, hệ thống sẽ tự động cập nhật tổng lượng nước
                    và tiến độ mục tiêu theo ngày ghi nhận.
                </div>

                {{-- Nút thao tác --}}
                <div class="d-flex flex-wrap gap-2 mt-4">

                    <button type="submit" class="btn btn-ft-primary">
                        <i class="bi bi-check-circle me-1"></i>
                        Lưu thay đổi
                    </button>

                    <a href="{{ route('nutrition.water-logs.index') }}"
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