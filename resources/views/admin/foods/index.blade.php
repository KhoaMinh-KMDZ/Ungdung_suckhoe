@extends('layouts.admin')

@section('page_title', 'Thư viện thực phẩm')

@section('content')
<div class="container-fluid">

    {{-- Tiêu đề trang --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Thư viện thực phẩm</h4>
            <p class="text-muted mb-0">
                Quản lý danh sách thực phẩm và thông tin dinh dưỡng.
            </p>
        </div>

        <a href="{{ route('admin.foods.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i>
            Thêm thực phẩm
        </a>
    </div>

    {{-- Thông báo kết quả --}}
    @if (session('success'))
    <div class="alert alert-success">
        {{ session('success') }}
    </div>
    @endif
    {{-- Form tìm kiếm và lọc thực phẩm --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form action="{{ route('admin.foods.index') }}" method="GET">
                <div class="row g-3 align-items-end">

                    {{-- Tìm kiếm theo tên --}}
                    <div class="col-md-4">
                        <label for="keyword" class="form-label">
                            Tên thực phẩm
                        </label>
                        <input type="text"
                            name="keyword"
                            id="keyword"
                            class="form-control"
                            placeholder="Nhập tên thực phẩm..."
                            value="{{ request('keyword') }}">
                    </div>

                    {{-- Lọc theo danh mục --}}
                    <div class="col-md-3">
                        <label for="category" class="form-label">
                            Danh mục
                        </label>
                        <select name="category" id="category" class="form-select">
                            <option value="">Tất cả danh mục</option>
                            @foreach ($categories as $category)
                            <option value="{{ $category }}"
                                {{ request('category') == $category ? 'selected' : '' }}>
                                {{ $category }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Lọc theo trạng thái --}}
                    <div class="col-md-3">
                        <label for="status" class="form-label">
                            Trạng thái
                        </label>
                        <select name="status" id="status" class="form-select">
                            <option value="">Tất cả trạng thái</option>
                            <option value="active"
                                {{ request('status') == 'active' ? 'selected' : '' }}>
                                Đang sử dụng
                            </option>
                            <option value="inactive"
                                {{ request('status') == 'inactive' ? 'selected' : '' }}>
                                Ngừng sử dụng
                            </option>
                        </select>
                    </div>

                    {{-- Nút thao tác --}}
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100 mb-2">
                            <i class="bi bi-search me-1"></i>
                            Tìm kiếm
                        </button>

                        <a href="{{ route('admin.foods.index') }}"
                            class="btn btn-outline-secondary w-100">
                            Làm mới
                        </a>
                    </div>

                </div>
            </form>
        </div>
    </div>
    {{-- Bảng danh sách thực phẩm --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0">Danh sách thực phẩm</h5>
                <span class="text-muted">
                    Tổng số: {{ $foods->total() }} thực phẩm
                </span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>STT</th>
                            <th>Tên thực phẩm</th>
                            <th>Danh mục</th>
                            <th>Đơn vị</th>
                            <th>Calo</th>
                            <th>Protein</th>
                            <th>Carb</th>
                            <th>Fat</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($foods as $food)
                        <tr>
                            <td>
                                {{ $foods->firstItem() + $loop->index }}
                            </td>

                            <td class="fw-semibold">
                                {{ $food->name }}
                            </td>

                            <td>{{ $food->category }}</td>
                            <td>{{ $food->unit }}</td>
                            <td>{{ number_format($food->calories, 2) }}</td>
                            <td>{{ number_format($food->protein, 2) }}g</td>
                            <td>{{ number_format($food->carb, 2) }}g</td>
                            <td>{{ number_format($food->fat, 2) }}g</td>

                            <td>
                                @if ($food->is_active)
                                <span class="badge bg-success">
                                    Đang sử dụng
                                </span>
                                @else
                                <span class="badge bg-secondary">
                                    Ngừng sử dụng
                                </span>
                                @endif
                            </td>

                            <td>
                                <div class="d-flex gap-2">
                                    {{-- Nút chỉnh sửa thực phẩm --}}
                                    <a href="{{ route('admin.foods.edit', $food->id) }}"
                                        class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil-square me-1"></i>
                                        Sửa
                                    </a>

                                    {{-- Nút ngừng sử dụng thực phẩm --}}
                                    @if ($food->is_active)
                                    <form action="{{ route('admin.foods.destroy', $food->id) }}"
                                        method="POST"
                                        onsubmit="return confirm('Bạn có chắc chắn muốn ngừng sử dụng thực phẩm này?');">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-x-circle me-1"></i>
                                            Ngừng sử dụng
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center py-4 text-muted">
                                Chưa có dữ liệu thực phẩm.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Phân trang --}}
            <div class="mt-3">
                {{ $foods->links() }}
            </div>

        </div>
    </div>
</div>
@endsection