@extends('layouts.app')

@section('title', 'Gói hội viên')
@section('page_title', 'Gói hội viên')

@section('content')
@if ($current)
    <p class="alert alert-success">
        Gói hiện tại <strong>{{ $current->plan->name }}</strong>,
        có hiệu lực đến hết ngày {{ $current->end_date->format('d/m/Y') }}.
    </p>
@else
    <p class="alert alert-info">Bạn đang dùng gói Free.</p>
@endif

@error('request_id')
    <p class="alert alert-danger">{{ $message }}</p>
@enderror

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">Tên gói</th>
                    <th scope="col">Giá</th>
                    <th scope="col">Thời hạn</th>
                    <th scope="col">Quyền lợi</th>
                    <th scope="col">Thao tác</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($plans as $plan)
                    <tr>
                        <th scope="row">{{ $plan->name }}</th>
                        <td>{{ number_format($plan->price, 0, ',', '.') }} đ</td>
                        <td>{{ $plan->duration_days > 0 ? $plan->duration_days . ' ngày' : 'Không giới hạn' }}</td>
                        <td>{{ $plan->description }}</td>
                        <td>
                            @if ($plan->isPremium())
                                <form method="POST"
                                      action="{{ route('membership.activate', $plan) }}"
                                      onsubmit="return confirm('Kích hoạt gói này bằng thanh toán mô phỏng? Gói mới sẽ thay thế gói Premium hiện tại nếu có.');">
                                    @csrf
                                    <input type="hidden" name="request_id"
                                           value="{{ \Illuminate\Support\Str::uuid() }}">

                                    <button type="submit" class="btn btn-sm btn-ft-primary">
                                        Thanh toán mô phỏng
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-muted">Hiện chưa có gói hội viên.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <h2 class="h5 mb-3">Lịch sử hội viên</h2>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Gói</th>
                        <th scope="col">Hiệu lực</th>
                        <th scope="col">Số tiền mô phỏng</th>
                        <th scope="col">Mã giao dịch</th>
                        <th scope="col">Trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($history as $subscription)
                        @php
                            $status = match (true) {
                                $subscription->status === 'cancelled' => 'Đã kết thúc',
                                $subscription->status === 'expired',
                                $subscription->end_date->lt(today()) => 'Hết hạn',
                                $subscription->start_date->gt(today()) => 'Chưa bắt đầu',
                                default => 'Còn hiệu lực',
                            };
                        @endphp

                        <tr>
                            <td>{{ $subscription->plan->name }}</td>
                            <td class="text-nowrap">
                                {{ $subscription->start_date->format('d/m/Y') }}
                                – {{ $subscription->end_date->format('d/m/Y') }}
                            </td>
                            <td>{{ number_format($subscription->amount, 0, ',', '.') }} đ</td>
                            <td class="text-break">{{ $subscription->transaction_code }}</td>
                            <td>{{ $status }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-muted">Chưa có giao dịch nâng cấp.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$history" item-label="giao dịch" />
    </div>
</div>
@endsection