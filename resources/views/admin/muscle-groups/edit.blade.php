@extends('layouts.admin')

@section('title', 'Sửa nhóm cơ')
@section('page_title', 'Sửa nhóm cơ')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST"
            action="{{ route('admin.muscle-groups.update', $group) }}"
            enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <x-form-field name="name"
                label="Tên nhóm cơ"
                :value="$group->name"
                maxlength="100"
                required />

            <x-form-field name="description"
                label="Mô tả"
                :value="$group->description"
                maxlength="255" />

            @if ($group->image)
            <p class="mb-2">Ảnh hiện tại</p>
            <img src="{{ asset('storage/' . $group->image) }}"
                alt="{{ $group->name }}"
                width="120"
                class="rounded mb-3">
            @endif

            <x-form-field name="image"
                label="Ảnh mới"
                type="file"
                accept=".jpg,.jpeg,.png,.webp"
                hint="Để trống nếu muốn giữ ảnh hiện tại." />

            <div class="mb-3">
                <label for="is_active" class="form-label">Trạng thái</label>
                <select id="is_active" name="is_active" class="form-select">
                    <option value="1" @selected((string) old('is_active', (int) $group->is_active) === '1')>
                        Đang hiển thị
                    </option>
                    <option value="0" @selected((string) old('is_active', (int) $group->is_active) === '0')>
                        Đã ẩn
                    </option>
                </select>
                @error('is_active')
                <div class="text-danger small">{{ $message }}</div>
                @enderror
            </div>

            <button type="submit" class="btn btn-ft-primary">Lưu thay đổi</button>
            <a href="{{ route('admin.muscle-groups.index') }}"
                class="btn btn-ft-outline">Quay lại</a>
        </form>
    </div>
</div>
@endsection