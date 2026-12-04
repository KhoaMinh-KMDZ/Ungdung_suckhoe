@extends('layouts.admin')

@section('title', 'Thư viện bài tập')
@section('page_title', 'Thư viện bài tập')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <a href="{{ route('admin.exercises.create') }}" class="btn btn-ft-primary mb-3">Thêm bài tập</a>

        @include('workout.exercises.filters', ['filterUrl' => route('admin.exercises.index')])

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Tên bài tập</th>
                        <th>Nhóm cơ</th>
                        <th>Độ khó</th>
                        <th>Calo/phút</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($exercises as $exercise)
                        <tr>
                            <td>
                                <img src="{{ $exercise->image ? asset('storage/' . $exercise->image) : asset('images/placeholder-wellness.svg') }}" alt="" width="40" height="40" class="rounded object-fit-cover me-2">
                                {{ $exercise->name }}
                            </td>
                            <td>{{ $exercise->muscleGroup->name }}</td>
                            <td>{{ $difficulties[$exercise->difficulty] }}</td>
                            <td>{{ number_format((float) $exercise->calories_per_min, 2, ',', '.') }}</td>
                            <td>{{ $exercise->is_active ? 'Đang hiển thị' : 'Đã ẩn' }}</td>
                            <td>
                                <a href="{{ route('admin.exercises.edit', $exercise) }}" class="btn btn-sm btn-ft-outline">Sửa</a>
                                <button type="button" class="btn btn-sm btn-outline-danger" data-confirm-trigger data-action="{{ route('admin.exercises.destroy', $exercise) }}" data-method="DELETE" data-title="Xác nhận xóa hoặc ẩn bài tập">Xóa</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-muted">Không tìm thấy bài tập phù hợp.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$exercises" item-label="bài tập" />
    </div>
</div>
@endsection