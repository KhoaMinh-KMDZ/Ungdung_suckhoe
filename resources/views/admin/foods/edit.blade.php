@extends('layouts.admin')

@section('page_title', 'Chỉnh sửa thực phẩm')

@section('content')
<div class="container-fluid">

    {{-- Tiêu đề trang --}}
    <div class="mb-4">
        <h4 class="fw-bold mb-1">Chỉnh sửa thực phẩm</h4>
        <p class="text-muted mb-0">
            Cập nhật thông tin và giá trị dinh dưỡng của thực phẩm.
        </p>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <form action="{{ route('admin.foods.update', $food->id) }}"
                  method="POST"
                  enctype="multipart/form-data">

                @csrf
                @method('PUT')

                <div class="row g-3">

                    {{-- Tên thực phẩm --}}
                    <div class="col-md-6">
                        <label for="name" class="form-label">
                            Tên thực phẩm
                        </label>

                        <input type="text"
                               name="name"
                               id="name"
                               class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name', $food->name) }}"
                               maxlength="150"
                               required>

                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Danh mục --}}
                    <div class="col-md-6">
                        <label for="category" class="form-label">
                            Danh mục
                        </label>

                        <input type="text"
                               name="category"
                               id="category"
                               class="form-control @error('category') is-invalid @enderror"
                               value="{{ old('category', $food->category) }}"
                               maxlength="50"
                               required>

                        @error('category')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Đơn vị tính --}}
                    <div class="col-md-6">
                        <label for="unit" class="form-label">
                            Đơn vị tính
                        </label>

                        <select name="unit"
                                id="unit"
                                class="form-select @error('unit') is-invalid @enderror"
                                required>

                            <option value="100g"
                                {{ old('unit', $food->unit) == '100g' ? 'selected' : '' }}>
                                100g
                            </option>

                            <option value="100ml"
                                {{ old('unit', $food->unit) == '100ml' ? 'selected' : '' }}>
                                100ml
                            </option>
                        </select>

                        @error('unit')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Calories --}}
                    <div class="col-md-6">
                        <label for="calories" class="form-label">
                            Calories (kcal)
                        </label>

                        <input type="number"
                               name="calories"
                               id="calories"
                               class="form-control @error('calories') is-invalid @enderror"
                               value="{{ old('calories', $food->calories) }}"
                               min="0"
                               max="99999.99"
                               step="0.01"
                               required>

                        @error('calories')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Protein --}}
                    <div class="col-md-4">
                        <label for="protein" class="form-label">
                            Protein (g)
                        </label>

                        <input type="number"
                               name="protein"
                               id="protein"
                               class="form-control @error('protein') is-invalid @enderror"
                               value="{{ old('protein', $food->protein) }}"
                               min="0"
                               max="9999.99"
                               step="0.01"
                               required>

                        @error('protein')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Carb --}}
                    <div class="col-md-4">
                        <label for="carb" class="form-label">
                            Carb (g)
                        </label>

                        <input type="number"
                               name="carb"
                               id="carb"
                               class="form-control @error('carb') is-invalid @enderror"
                               value="{{ old('carb', $food->carb) }}"
                               min="0"
                               max="9999.99"
                               step="0.01"
                               required>

                        @error('carb')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Fat --}}
                    <div class="col-md-4">
                        <label for="fat" class="form-label">
                            Fat (g)
                        </label>

                        <input type="number"
                               name="fat"
                               id="fat"
                               class="form-control @error('fat') is-invalid @enderror"
                               value="{{ old('fat', $food->fat) }}"
                               min="0"
                               max="9999.99"
                               step="0.01"
                               required>

                        @error('fat')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Hình ảnh hiện tại --}}
                    <div class="col-12">
                        <label class="form-label">Hình ảnh hiện tại</label>

                        @if ($food->image)
                            <div class="mb-3">
                                <img src="{{ asset('storage/' . $food->image) }}"
                                     alt="{{ $food->name }}"
                                     style="width: 150px; height: 150px; object-fit: cover;"
                                     class="rounded border">
                            </div>
                        @else
                            <p class="text-muted">
                                Thực phẩm chưa có hình ảnh.
                            </p>
                        @endif
                    </div>

                    {{-- Tải ảnh mới --}}
                    <div class="col-12">
                        <label for="image" class="form-label">
                            Chọn hình ảnh mới
                        </label>

                        <input type="file"
                               name="image"
                               id="image"
                               class="form-control @error('image') is-invalid @enderror"
                               accept=".jpg,.jpeg,.png,.webp">

                        @error('image')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror

                        <small class="text-muted">
                            Chấp nhận JPG, JPEG, PNG hoặc WEBP. Dung lượng tối đa 2MB.
                            Nếu không chọn ảnh mới, hình ảnh hiện tại sẽ được giữ nguyên.
                        </small>
                    </div>

                </div>

                {{-- Nút thao tác --}}
                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i>
                        Lưu thay đổi
                    </button>

                    <a href="{{ route('admin.foods.index') }}"
                       class="btn btn-outline-secondary">
                        Hủy
                    </a>
                </div>

            </form>

        </div>
    </div>

</div>
@endsection