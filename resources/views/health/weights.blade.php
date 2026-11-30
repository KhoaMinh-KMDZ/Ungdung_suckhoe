@extends('layouts.app')

@section('title', 'Nhật ký cân nặng – FitTrack')
@section('page_title', 'Nhật ký cân nặng')

@section('topbar_actions')
    <a href="#formGhiCanNang" class="btn btn-ft-primary btn-sm" data-weight-new-trigger>
        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Ghi cân nặng
    </a>
@endsection

@section('content')
@php
    $weightsSource = $weights ?? [];
    $isPaginator = $weightsSource instanceof \Illuminate\Pagination\AbstractPaginator;
    $paginatorWithQuery = $isPaginator ? $weightsSource->withQueryString() : null;
    $previousPageUrl = $paginatorWithQuery ? $paginatorWithQuery->previousPageUrl() : null;

    $weightRows = $isPaginator
        ? collect($weightsSource->items())
        : collect($weightsSource);
    $weightsIsEmpty = $weightRows->isEmpty();
    $isEmptyPaginatedPage = $weightsIsEmpty && $previousPageUrl !== null;

    // Chỉ hiện tổng số bản ghi khi nguồn là LengthAwarePaginator
    $weightsTotal = ($weightsSource instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
        ? $weightsSource->total()
        : null;

    // Biểu đồ dùng $chartLogs riêng, không tự fallback từ $weights
    $chartLogsSorted = isset($chartLogs)
        ? collect($chartLogs)->sortBy('log_date')->values()
        : collect();

    $summary = $summary ?? [];
    $latestWeight = array_key_exists('latest_weight', $summary) ? $summary['latest_weight'] : null;
    $delta = array_key_exists('delta', $summary) ? $summary['delta'] : null;
    $targetWeight = array_key_exists('target_weight', $summary)
        ? $summary['target_weight']
        : ($profile->target_weight_kg ?? null);

    $isFiltered = filled(request('from')) || filled(request('to'));

    $hasStoreRoute = \Illuminate\Support\Facades\Route::has('health.weights.store');
    $hasIndexRoute = \Illuminate\Support\Facades\Route::has('health.weights.index');
    $hasDestroyRoute = \Illuminate\Support\Facades\Route::has('health.weights.destroy');

    $storeAction = $hasStoreRoute ? route('health.weights.store') : '#';
    $indexAction = $hasIndexRoute ? route('health.weights.index') : '#';

    $chartPoints = $chartLogsSorted->map(function ($item) {
        $d = \Illuminate\Support\Carbon::parse($item->log_date);
        return [
            'date'     => $d->format('Y-m-d'),
            'label'    => $d->format('d/m'),
            'fullDate' => $d->format('d/m/Y'),
            'weight'   => (float) $item->weight_kg,
        ];
    })->values();

    $existingDates = isset($existingDates)
        ? collect($existingDates)->values()
        : $weightRows->merge($chartLogsSorted)
            ->map(fn ($item) => \Illuminate\Support\Carbon::parse($item->log_date)->format('Y-m-d'))
            ->unique()
            ->values();

    $deltaLabel = null;
    $deltaTone = 'neutral';
    if ($delta !== null) {
        if ($delta > 0) {
            $deltaLabel = '+' . number_format((float) $delta, 1) . ' kg';
            $deltaTone = 'warning';
        } elseif ($delta < 0) {
            $deltaLabel = number_format((float) $delta, 1) . ' kg';
            $deltaTone = 'success';
        } else {
            $deltaLabel = '0.0 kg';
            $deltaTone = 'teal';
        }
    }
    $todayIso = now()->format('Y-m-d');
@endphp

{{-- =====================================================================
     THẺ TÓM TẮT ĐẦU TRANG
     ===================================================================== --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-4">
        <x-stat-card
            label="Cân nặng mới nhất"
            :value="$latestWeight !== null ? number_format((float) $latestWeight, 1) : null"
            :unit="$latestWeight !== null ? 'kg' : null"
            hint="Theo lần ghi gần nhất"
            icon="bi-speedometer"
            tone="success"
        />
    </div>
    <div class="col-12 col-sm-4">
        <x-stat-card
            label="So với lần ghi trước"
            :value="$deltaLabel"
            hint="Chênh lệch giữa 2 mốc gần nhất"
            icon="bi-arrow-left-right"
            :tone="$deltaTone"
        />
    </div>
    <div class="col-12 col-sm-4">
        <x-stat-card
            label="Cân nặng mục tiêu"
            :value="$targetWeight !== null ? number_format((float) $targetWeight, 1) : null"
            :unit="$targetWeight !== null ? 'kg' : null"
            hint="Đặt tại trang Hồ sơ sức khỏe"
            icon="bi-bullseye"
            tone="warning"
        />
    </div>
</div>

@if (!$profile)
    <p class="small text-muted">
        <a href="{{ route('health.profile.edit') }}">Tạo hồ sơ sức khỏe</a> để hiển thị cân nặng mục tiêu trên biểu đồ.
    </p>
@endif

<div class="row g-4">
    {{-- =================================================================
         CỘT TRÁI: BIỂU ĐỒ + BỘ LỌC NGÀY + BẢNG LỊCH SỬ
         ================================================================= --}}
    <div class="col-lg-8">
        <div class="ft-card p-3 p-sm-4 mb-4">
            <div class="d-flex flex-column flex-xl-row align-items-xl-center justify-content-between gap-3 mb-3">
                <div class="min-w-0">
                    <h2 class="h6 fw-bold mb-0">Biểu đồ biến động cân nặng</h2>
                    <div class="small text-muted">Đường xanh là cân nặng thực tế, đường nét đứt là cân nặng mục tiêu.</div>
                </div>

                {{-- Lọc khoảng ngày --}}
                <form method="GET" action="{{ $indexAction }}" class="row g-2 align-items-end">
                    <div class="col-6 col-sm-auto">
                        <label for="filterFrom" class="small text-muted d-block mb-1">Từ ngày</label>
                        <input type="date" id="filterFrom" name="from" value="{{ request('from') }}" class="form-control form-control-sm">
                        @error('from') <div class="small text-danger">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-6 col-sm-auto">
                        <label for="filterTo" class="small text-muted d-block mb-1">Đến ngày</label>
                        <input type="date" id="filterTo" name="to" value="{{ request('to') }}" class="form-control form-control-sm">
                        @error('to') <div class="small text-danger">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12 col-sm-auto d-flex gap-2">
                        <button type="submit"
                                class="btn btn-ft-outline btn-sm flex-grow-1"
                                @disabled(!$hasIndexRoute)
                                @if(!$hasIndexRoute) data-pending-submit="1" aria-disabled="true" title="Chức năng lọc đang chờ tích hợp" @endif>
                            {{ $hasIndexRoute ? 'Lọc' : 'Lọc (Chờ tích hợp)' }}
                        </button>
                        @if ($isFiltered && $hasIndexRoute)
                            <a href="{{ $indexAction }}" class="btn btn-link btn-sm text-decoration-none text-muted px-2">Xóa lọc</a>
                        @endif
                    </div>
                </form>
            </div>

            {{-- Luôn vẽ biểu đồ khi $chartLogs có điểm (kể cả khi bảng đang ở trang phân trang rỗng) --}}
            @if ($chartPoints->isNotEmpty())
                @if ($chartPoints->count() === 1)
                    <div class="ft-alert ft-alert-info small mb-3 py-2">
                        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                        Hiện mới có <strong>1 điểm đo</strong>. Ghi thêm cân nặng ở một ngày khác để hiển thị đường xu hướng nối liền.
                    </div>
                @endif

                <div class="ft-chart-box">
                    <canvas id="weightProgressChart"
                            data-points='@json($chartPoints)'
                            data-target="{{ $targetWeight !== null ? (float) $targetWeight : '' }}"
                            aria-label="Biểu đồ đường cân nặng theo ngày"
                            role="img"></canvas>

                    <div id="weightChartFallback" class="ft-alert ft-alert-warning small d-none" role="status">
                        <i class="bi bi-wifi-off me-1" aria-hidden="true"></i>
                        Không thể tải biểu đồ lúc này. Bạn vẫn có thể xem, thêm, sửa và xóa đầy đủ số đo trong bảng lịch sử bên dưới.
                    </div>
                </div>
            @elseif ($isEmptyPaginatedPage)
                <x-empty-state
                    icon="bi-files"
                    title="Trang này chưa có bản ghi"
                    description="Trang bạn đang xem chưa có dữ liệu biểu đồ. Quay lại trang trước để xem các bản ghi gần hơn.">
                    <a href="{{ $previousPageUrl }}" class="btn btn-ft-primary btn-sm">
                        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Về trang trước
                    </a>
                </x-empty-state>
            @elseif ($weightsIsEmpty && $isFiltered)
                <x-empty-state
                    icon="bi-calendar-x"
                    title="Không có kết quả trong khoảng ngày đã lọc"
                    description="Thử mở rộng khoảng ngày lọc hoặc xóa bộ lọc để xem toàn bộ lịch sử cân nặng của bạn.">
                    @if ($hasIndexRoute)
                        <a href="{{ $indexAction }}" class="btn btn-ft-outline btn-sm">Xem tất cả bản ghi</a>
                    @endif
                </x-empty-state>
            @elseif ($weightsIsEmpty)
                <x-empty-state
                    icon="bi-graph-up"
                    title="Chưa có bản ghi cân nặng nào"
                    description="Ghi số đo đầu tiên ở biểu mẫu bên cạnh để bắt đầu theo dõi xu hướng cân nặng của bạn.">
                    <a href="#formGhiCanNang" class="btn btn-ft-primary btn-sm" data-weight-new-trigger>Ghi cân nặng đầu tiên</a>
                </x-empty-state>
            @else
                <x-empty-state
                    icon="bi-bar-chart-line"
                    title="Chưa có dữ liệu biểu đồ"
                    description="Biểu đồ hiện chưa có dữ liệu để vẽ. Bạn vẫn có thể xem và quản lý đầy đủ số đo trong bảng lịch sử bên dưới."
                />
            @endif
        </div>

        {{-- Bảng lịch sử cân nặng --}}
        <div class="ft-card p-3 p-sm-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <h2 class="h6 fw-bold mb-0">Lịch sử số đo theo ngày</h2>
                @if ($weightsTotal !== null)
                    <span class="small text-muted ft-num">{{ number_format((int) $weightsTotal, 0, ',', '.') }} bản ghi</span>
                @endif
            </div>

            @if ($isEmptyPaginatedPage)
                <x-empty-state
                    icon="bi-file-earmark-text"
                    title="Trang này chưa có bản ghi"
                    description="Bạn đang ở trang không còn bản ghi cân nặng nào. Bấm nút bên dưới để quay lại trang trước với bộ lọc hiện tại.">
                    <a href="{{ $previousPageUrl }}" class="btn btn-ft-primary btn-sm">
                        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Về trang trước
                    </a>
                </x-empty-state>
                <x-pagination :paginator="$weightsSource" item-label="bản ghi" />
            @elseif ($weightsIsEmpty)
                <p class="small text-muted mb-0">
                    {{ $isFiltered ? 'Không có kết quả trong khoảng ngày đã lọc.' : 'Chưa có dữ liệu để hiển thị trong danh sách.' }}
                </p>
            @else
                <div class="table-responsive">
                    <table class="table ft-table ft-table-responsive-cards">
                        <thead>
                            <tr>
                                <th>Ngày ghi</th>
                                <th>Cân nặng</th>
                                <th>Ghi chú</th>
                                <th class="text-end">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($weightRows as $log)
                                @php
                                    $logDateIso = \Illuminate\Support\Carbon::parse($log->log_date)->format('Y-m-d');
                                    $logDateLabel = \Illuminate\Support\Carbon::parse($log->log_date)->format('d/m/Y');
                                    $deleteUrl = $hasDestroyRoute ? route('health.weights.destroy', $log->id) : '#';
                                @endphp
                                <tr>
                                    <td data-label="Ngày ghi" class="fw-semibold ft-num ft-nowrap">{{ $logDateLabel }}</td>
                                    <td data-label="Cân nặng" class="fw-bold ft-num ft-nowrap" style="color: var(--ft-primary);">
                                        {{ number_format((float) $log->weight_kg, 1) }} kg
                                    </td>
                                    <td data-label="Ghi chú" class="text-muted ft-note-cell ft-cell-stack">
                                        {{ $log->note ?: '—' }}
                                    </td>
                                    <td data-label="Thao tác" class="text-end ft-cell-stack ft-nowrap">
                                        <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                            <button type="button"
                                                    class="btn btn-ft-outline btn-sm ft-nowrap"
                                                    data-edit-weight
                                                    data-date="{{ $logDateIso }}"
                                                    data-weight="{{ number_format((float) $log->weight_kg, 1, '.', '') }}"
                                                    data-note="{{ $log->note ?? '' }}"
                                                    aria-label="Sửa cân nặng ngày {{ $logDateLabel }}">
                                                <i class="bi bi-pencil" aria-hidden="true"></i>
                                                <span class="ms-1">Sửa</span>
                                            </button>

                                            <button type="button"
                                                    class="btn btn-ft-danger-soft btn-sm ft-nowrap"
                                                    data-confirm-trigger
                                                    data-action="{{ $deleteUrl }}"
                                                    data-pending="{{ $hasDestroyRoute ? '0' : '1' }}"
                                                    data-method="DELETE"
                                                    data-title="Xóa bản ghi cân nặng"
                                                    data-target-name="Ngày {{ $logDateLabel }} • {{ number_format((float) $log->weight_kg, 1) }} kg"
                                                    data-message="Bản ghi cân nặng này sẽ bị xóa khỏi biểu đồ và lịch sử của bạn."
                                                    data-confirm-label="Xóa bản ghi"
                                                    data-tone="danger"
                                                    aria-label="Xóa cân nặng ngày {{ $logDateLabel }}">
                                                <i class="bi bi-trash3" aria-hidden="true"></i>
                                                <span class="ms-1">Xóa</span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <x-pagination :paginator="$weightsSource" item-label="bản ghi" />
            @endif
        </div>
    </div>

    {{-- =================================================================
         CỘT PHẢI: BIỂU MẪU GHI / SỬA CÂN NẶNG (PHÂN BIỆT RÕ 2 CHẾ ĐỘ)
         ================================================================= --}}
    <div class="col-lg-4">
        <div id="formGhiCanNang" class="ft-card p-3 p-sm-4 ft-sticky-lg">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <i id="weightFormIcon" class="bi bi-plus-circle text-success fs-5 flex-shrink-0" aria-hidden="true"></i>
                    <h2 id="weightFormTitle" class="h6 fw-bold mb-0 ft-text-wrap">Ghi cân nặng mới</h2>
                </div>
                <span id="weightEditBadge" class="ft-role-pill ft-badge-teal d-none">
                    <i class="bi bi-pencil-square" aria-hidden="true"></i>Đang sửa
                </span>
            </div>

            @if (!$hasStoreRoute)
                <div class="ft-pending-banner mb-3" role="status">
                    <i class="bi bi-hourglass-split mt-1 flex-shrink-0" aria-hidden="true"></i>
                    <span><strong>Chờ tích hợp:</strong> Biểu mẫu ghi cân nặng đang chờ kết nối hệ thống nên nút lưu đang tạm khóa.</span>
                </div>
            @endif

            <div id="weightModeNotice" class="ft-alert ft-alert-info small mb-3 py-2 d-none" role="status"></div>

            <form id="ftWeightForm"
                  method="POST"
                  action="{{ $storeAction }}"
                  data-mode="create"
                  data-default-date="{{ $todayIso }}"
                  data-existing-dates='@json($existingDates)'
                  data-submit-loading
                  novalidate>
                @csrf

                <x-form-field
                    id="weightLogDate"
                    name="log_date"
                    label="Ngày đo"
                    type="date"
                    :value="$todayIso"
                    min="1900-01-01"
                    :max="$todayIso"
                    hint="Mỗi ngày lưu một bản ghi. Chọn lại ngày cũ để cập nhật."
                    :required="true"
                />

                <x-form-field
                    id="weightLogKg"
                    name="weight_kg"
                    label="Cân nặng"
                    type="number"
                    step="0.1"
                    min="20"
                    max="300"
                    unit="kg"
                    placeholder="Ví dụ: 74.8"
                    hint="Giá trị hợp lệ từ 20 đến 300 kg."
                    :required="true"
                />

                <div class="mb-3">
                    <label for="weightLogNote" class="form-label fw-semibold small mb-1">Ghi chú (tùy chọn)</label>
                    <textarea id="weightLogNote"
                              name="note"
                              rows="2"
                              maxlength="255"
                              placeholder="Ví dụ: Cân buổi sáng sau khi đi bộ"
                              class="form-control @error('note') is-invalid @enderror">{{ is_string(old('note')) ? old('note') : '' }}</textarea>
                    @error('note')
                        <div class="invalid-feedback d-block small mt-1" role="alert">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <button type="submit"
                            class="btn btn-ft-primary flex-grow-1 py-2"
                            @disabled(!$hasStoreRoute)
                            @if(!$hasStoreRoute) data-pending-submit="1" aria-disabled="true" @endif>
                        <span class="btn-label">{{ $hasStoreRoute ? 'Lưu cân nặng' : 'Lưu cân nặng (Chờ tích hợp)' }}</span>
                        <span class="btn-spinner" aria-hidden="true">
                            <span class="spinner-border spinner-border-sm"></span>
                            <span>Đang lưu...</span>
                        </span>
                    </button>

                    <button type="button"
                            id="weightCancelEditBtn"
                            class="btn btn-ft-outline py-2 d-none">
                        Hủy sửa
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script src="{{ asset('js/weight-chart.js') }}"></script>
@endpush
