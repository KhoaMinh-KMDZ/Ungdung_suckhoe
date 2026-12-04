@extends('layouts.admin')

@section('page_title', 'Thêm thực phẩm')

@section('content')
<div class="container-fluid">

    <div class="mb-4">
        <h4 class="fw-bold mb-1">Thêm thực phẩm</h4>
        <p class="text-muted mb-0">
            Nhập thông tin dinh dưỡng để bổ sung thực phẩm vào thư viện.
        </p>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <form action="{{ route('admin.foods.store') }}"
                  method="POST"
                  enctype="multipart/form-data">

                @csrf

                <div class="row g-3">

                    <div class="col-md-6">
                        <label for="name" class="form-label">
                            Tên thực phẩm
                        </label>
                        <input type="text"
                               name="name"
                               id="name"
                               class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name') }}"
                               maxlength="150"
                               required>

                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="category" class="form-label">
                            Danh mục
                        </label>
                        <input type="text"
                               name="category"
                               id="category"
                               class="form-control @error('category') is-invalid @enderror"
                               value="{{ old('category') }}"
                               maxlength="50"
                               required>

                        @error('category')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="unit" class="form-label">
                            Đơn vị tính
                        </label>
                        <select name="unit"
                                id="unit"
                                class="form-select @error('unit') is-invalid @enderror"
                                required>
                            <option value="100g" {{ old('unit', '100g') == '100g' ? 'selected' : '' }}>
                                100g
                            </option>
                            <option value="100ml" {{ old('unit') == '100ml' ? 'selected' : '' }}>
                                100ml
                            </option>
                        </select>

                        @error('unit')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="calories" class="form-label">
                            Calories (kcal)
                        </label>
                        <input type="number"
                               name="calories"
                               id="calories"
                               class="form-control @error('calories') is-invalid @enderror"
                               value="{{ old('calories') }}"
                               min="0"
                               max="99999.99"
                               step="0.01"
                               required>

                        @error('calories')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="protein" class="form-label">
                            Protein (g)
                        </label>
                        <input type="number"
                               name="protein"
                               id="protein"
                               class="form-control @error('protein') is-invalid @enderror"
                               value="{{ old('protein', 0) }}"
                               min="0"
                               max="9999.99"
                               step="0.01"
                               required>

                        @error('protein')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="carb" class="form-label">
                            Carb (g)
                        </label>
                        <input type="number"
                               name="carb"
                               id="carb"
                               class="form-control @error('carb') is-invalid @enderror"
                               value="{{ old('carb', 0) }}"
                               min="0"
                               max="9999.99"
                               step="0.01"
                               required>

                        @error('carb')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="fat" class="form-label">
                            Fat (g)
                        </label>
                        <input type="number"
                               name="fat"
                               id="fat"
                               class="form-control @error('fat') is-invalid @enderror"
                               value="{{ old('fat', 0) }}"
                               min="0"
                               max="9999.99"
                               step="0.01"
                               required>

                        @error('fat')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label for="image" class="form-label">
                            Hình ảnh thực phẩm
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
                        </small>
                    </div>

                </div>

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary">
                        Lưu thực phẩm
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