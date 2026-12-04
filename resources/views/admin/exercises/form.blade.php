@extends('layouts.admin')

@php($editing = $exercise->exists)

@section('title', $editing ? 'Sửa bài tập' : 'Thêm bài tập')
@section('page_title', $editing ? 'Sửa bài tập' : 'Thêm bài tập')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST" action="{{ $editing ? route('admin.exercises.update', $exercise) : route('admin.exercises.store') }}" enctype="multipart/form-data">
            @csrf

            @if ($editing)
                @method('PUT')
            @endif

            <x-form-field name="name" label="Tên bài tập" :value="$exercise->name" maxlength="150" required />

            <div class="mb-3">
                <label for="muscle_group_id" class="form-label">Nhóm cơ</label>
                <select id="muscle_group_id" name="muscle_group_id" class="form-select" required>
                    <option value="">Chọn nhóm cơ</option>
                    @foreach ($groups as $group)
                        <option value="{{ $group->id }}" @selected(old('muscle_group_id', $exercise->muscle_group_id) == $group->id)>{{ $group->name }}</option>
                    @endforeach
                </select>
                @error('muscle_group_id')
                    <div class="text-danger small">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="difficulty" class="form-label">Độ khó</label>
                <select id="difficulty" name="difficulty" class="form-select" required>
                    @foreach ($difficulties as $value => $label)
                        <option value="{{ $value }}" @selected(old('difficulty', $exercise->difficulty) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('difficulty')
                    <div class="text-danger small">{{ $message }}</div>
                @enderror
            </div>

            <x-form-field name="equipment" label="Dụng cụ" :value="$exercise->equipment" maxlength="100" />
            <x-form-field name="calories_per_min" label="Calo mỗi phút" :value="$exercise->calories_per_min" type="number" min="0.01" max="999.99" step="0.01" required />
            <x-form-field name="video_url" label="Đường dẫn video" :value="$exercise->video_url" type="url" maxlength="255" />

            <div class="mb-3">
                <label for="instructions" class="form-label">Hướng dẫn</label>
                <textarea id="instructions" name="instructions" class="form-control" rows="4" maxlength="10000">{{ old('instructions', $exercise->instructions) }}</textarea>
                @error('instructions')
                    <div class="text-danger small">{{ $message }}</div>
                @enderror
            </div>

            @if ($exercise->image)
                <p class="mb-2">Ảnh hiện tại</p>
                <img src="{{ asset('storage/' . $exercise->image) }}" alt="{{ $exercise->name }}" width="120" class="rounded mb-3">
            @endif

            <x-form-field name="image" label="Ảnh bài tập" type="file" accept=".jpg,.jpeg,.png,.webp" hint="JPG, PNG hoặc WebP, tối đa 2 MB. Khi sửa, để trống để giữ ảnh cũ." />

            @if ($editing)
                <div class="mb-3">
                    <label for="is_active" class="form-label">Trạng thái</label>
                    <select id="is_active" name="is_active" class="form-select">
                        <option value="1" @selected((string) old('is_active', (int) $exercise->is_active) === '1')>Đang hiển thị</option>
                        <option value="0" @selected((string) old('is_active', (int) $exercise->is_active) === '0')>Đã ẩn</option>
                    </select>
                    @error('is_active')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>
            @endif

            <button type="submit" class="btn btn-ft-primary">{{ $editing ? 'Lưu thay đổi' : 'Lưu bài tập' }}</button>
            <a href="{{ route('admin.exercises.index') }}" class="btn btn-ft-outline">Quay lại</a>
        </form>
    </div>
</div>
@endsection