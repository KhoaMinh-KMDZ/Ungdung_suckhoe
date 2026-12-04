@extends('layouts.admin')

@section('title', 'Quản lý gói hội viên')
@section('page_title', 'Quản lý gói hội viên')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <a href="{{ route('admin.membership-plans.create') }}" class="btn btn-ft-primary mb-3">
            Thêm gói hội viên
        </a>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th scope="col">Tên gói</th>
                        <th scope="col">Giá</th>
                        <th scope="col">Thời hạn</th>
                        <th scope="col">Lượt đăng ký</th>
                        <th scope="col">Trạng thái</th>
                        <th scope="col">Thao tác</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($plans as $plan)
                        <tr>
                            <td>{{ $plan->name }}</td>
                            <td>{{ number_format($plan->price, 0, ',', '.') }} đ</td>
                            <td>{{ $plan->duration_days > 0 ? $plan->duration_days . ' ngày' : 'Không giới hạn' }}</td>
                            <td>{{ $plan->subscriptions_count }}</td>
                            <td>{{ $plan->is_active ? 'Đang mở' : 'Đã ẩn' }}</td>
                            <td class="text-nowrap">
                                <a href="{{ route('admin.membership-plans.edit', $plan) }}"
                                   class="btn btn-sm btn-ft-outline">
                                    Sửa
                                </a>

                                @if ($plan->is_active)
                                    <form method="POST"
                                          action="{{ route('admin.membership-plans.destroy', $plan) }}"
                                          class="d-inline"
                                          onsubmit="return confirm('Ẩn gói này khỏi trang đăng ký?');">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            Ẩn gói
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-muted">Chưa có gói hội viên.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$plans" item-label="gói hội viên" />
    </div>
</div>
@endsection