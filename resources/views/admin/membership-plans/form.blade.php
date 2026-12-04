@extends('layouts.admin')

@php($editing = $plan->exists)

@section('title', $editing ? 'Sửa gói hội viên' : 'Thêm gói hội viên')
@section('page_title', $editing ? 'Sửa gói hội viên' : 'Thêm gói hội viên')

@section('content')
<div class="card border-0 shadow-sm">
    <form method="POST"
        class="card-body"
        action="{{ $editing ? route('admin.membership-plans.update', $plan) : route('admin.membership-plans.store') }}">
        @csrf

        @if ($editing)
        @method('PUT')
        @endif

        <x-form-field name="name" label="Tên gói" :value="$plan->name" maxlength="100" required />

        <x-form-field name="price" label="Giá gói" :value="$plan->price"
            type="number" min="0" max="999999999999" step="1" unit="đ" required />

        <x-form-field name="duration_days" label="Số ngày hiệu lực" :value="$plan->duration_days"
            type="number" min="0" step="1"
            hint="Nhập 0 cho gói miễn phí không giới hạn thời hạn." required />

        <x-form-field name="description" label="Mô tả" :value="$plan->description" maxlength="255" />

        <div class="mb-3">
            <label for="is_active" class="form-label">Trạng thái</label>
            <select id="is_active" name="is_active" class="form-select" required>
                <option value="1" @selected((int) old('is_active', $plan->is_active) === 1)>Đang mở</option>
                <option value="0" @selected((int) old('is_active', $plan->is_active) === 0)>Đã ẩn</option>
            </select>

            @error('is_active')
            <div class="text-danger small">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-ft-primary">
            {{ $editing ? 'Lưu thay đổi' : 'Thêm gói' }}
        </button>

        <a href="{{ route('admin.membership-plans.index') }}" class="btn btn-ft-outline">
            Quay lại
        </a>
    </form>
</div>
@endsection