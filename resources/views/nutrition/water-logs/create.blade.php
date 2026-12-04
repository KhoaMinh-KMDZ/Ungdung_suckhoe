@extends('layouts.app')

@section('page_title', 'Ghi nhận uống nước')

@section('content')
<div class="container-fluid">

    {{-- Tiêu đề trang --}}
    <div class="mb-4">
        <h4 class="fw-bold mb-1">Ghi nhận uống nước</h4>
        <p class="text-muted mb-0">
            Theo dõi lượng nước đã uống để duy trì thói quen bổ sung nước mỗi ngày.
        </p>
    </div>

    {{-- Biểu mẫu ghi nhận lượng nước --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            <form action="{{ route('nutrition.water-logs.store') }}"
                  method="POST">
                @csrf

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
                               value="{{ old('log_date', $date) }}"
                               max="{{ $today }}"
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
                               value="{{ old('amount_ml') }}"
                               min="1"
                               max="4294967295"
                               step="1"
                               placeholder="Ví dụ: 250"
                               required>

                        @error('amount_ml')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror

                        <div class="form-text">
                            Nhập lượng nước đã uống theo đơn vị mililit (ml).
                        </div>
                    </div>

                </div>

                {{-- Gợi ý lượng nước --}}
                <div class="alert alert-info mt-4 mb-0">
                    <i class="bi bi-info-circle me-1"></i>
                    Bạn có thể ghi nhận lượng nước theo từng lần uống,
                    ví dụ 250 ml, 500 ml hoặc 750 ml.
                </div>

                {{-- Nút thao tác --}}
                <div class="d-flex flex-wrap gap-2 mt-4">

                    <button type="submit" class="btn btn-ft-primary">
                        <i class="bi bi-check-circle me-1"></i>
                        Lưu nhật ký
                    </button>

                    <a href="{{ route('nutrition.water-logs.index', ['date' => $date]) }}"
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