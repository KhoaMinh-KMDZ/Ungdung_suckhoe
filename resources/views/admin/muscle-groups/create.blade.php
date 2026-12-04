@extends('layouts.admin')

@section('title', 'Thêm nhóm cơ')
@section('page_title', 'Thêm nhóm cơ')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST"
            action="{{ route('admin.muscle-groups.store') }}"
            enctype="multipart/form-data">
            @csrf

            <x-form-field name="name"
                label="Tên nhóm cơ"
                maxlength="100"
                required />

            <x-form-field name="description"
                label="Mô tả"
                maxlength="255" />

            <x-form-field name="image"
                label="Ảnh nhóm cơ"
                type="file"
                accept=".jpg,.jpeg,.png,.webp"
                hint="JPG, PNG hoặc WebP, tối đa 2 MB." />

            <button type="submit" class="btn btn-ft-primary">Lưu</button>

            <a href="{{ route('admin.muscle-groups.index') }}"
                class="btn btn-ft-outline">Quay lại</a>
        </form>
    </div>
</div>
@endsection