@extends('layouts.coach')

@section('title', 'Giáo án của tôi')
@section('page_title', 'Giáo án của tôi')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <a href="{{ route('coach.workout-plans.create') }}" class="btn btn-ft-primary mb-3">
            Tạo giáo án mới
        </a>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th scope="col">Tên giáo án</th>
                        <th scope="col">Trình độ</th>
                        <th scope="col">Số tuần</th>
                        <th scope="col">Số buổi</th>
                        <th scope="col">Trạng thái</th>
                        <th scope="col">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($plans as $plan)
                    <tr>
                        <td>{{ $plan->name }}</td>
                        <td>{{ $levels[$plan->level] }}</td>
                        <td>{{ $plan->duration_weeks }}</td>
                        <td>{{ $plan->days_count }}</td>
                        <td>{{ $plan->is_active ? 'Đang hiển thị' : 'Đã ẩn' }}</td>
                        <td>
                            <a href="{{ route('coach.workout-plans.edit', $plan) }}"
                                class="btn btn-sm btn-ft-outline">
                                Sửa
                            </a>

                            <a href="{{ route('coach.workout-plans.students', $plan) }}"
                                class="btn btn-sm btn-ft-outline">
                                Học viên
                            </a>

                            <form method="POST"
                                action="{{ route('coach.workout-plans.destroy', $plan) }}"
                                class="d-inline"
                                onsubmit="return confirm('Bạn muốn xóa hoặc ẩn giáo án này?');">
                                @csrf
                                @method('DELETE')

                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    Xóa
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-muted">Bạn chưa tạo giáo án nào.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$plans" item-label="giáo án" />
    </div>
</div>
@endsection