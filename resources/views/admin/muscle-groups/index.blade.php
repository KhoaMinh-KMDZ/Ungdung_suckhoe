@extends('layouts.admin')
@section('title', 'Quản lý nhóm cơ')
@section('page-title', 'Quản lý nhóm cơ')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <a href="{{ route('admin.muscle-groups.create') }}"
            class="btn btn-ft-primary mb-3">
            Thêm nhóm cơ
        </a>

        <form method="GET" action="{{ route('admin.muscle-groups.index') }}" class="d-flex gap-2 mb-3">
            <input type="search" name="q" class="form-control" placeholder="Nhập tên nhóm cơ" aria-label="Tên nhóm cơ" value="{{ $search }}">
            <button type="submit" class="btn btn-ft-primary">Tìm</button>
        </form>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Tên nhóm cơ</th>
                        <th>Mô tả</th>
                        <th>Số bài tập</th>
                        <th>Trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($groups as $group)
                    <tr>
                        <td>{{ $group->name }}</td>
                        <td>{{ $group->description ?? '—' }}</td>
                        <td>{{ $group->exercises_count }}</td>
                        <td>{{ $group->is_active ? 'Đang hiển thị' : 'Đã ẩn' }}</td>
                        <td>
                            <a href="{{ route('admin.muscle-groups.edit', $group) }}" class="btn btn-sm btn-ft-outline">Sửa</a>
                            <button type="button" class="btn btn-sm btn-outline-danger" data-confirm-trigger data-action="{{ route('admin.muscle-groups.destroy', $group) }}" 
                            data-method="DELETE" data-title="Xác nhận xóa hoặc ẩn nhóm cơ">Xóa</button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="text-muted">
                            Không tìm thấy nhóm cơ.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$groups" item-label="nhóm cơ" />
    </div>
</div>
@endsection