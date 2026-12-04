@extends('layouts.app')

@section('page_title', 'Tổng quan hôm nay')

@section('content')
<div class="container-fluid">

    {{-- Tiêu đề Dashboard --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Tổng quan hôm nay</h4>
            <p class="text-muted mb-0">
                Theo dõi tình trạng dinh dưỡng ngày
                {{ \Carbon\Carbon::parse($today)->format('d/m/Y') }}.
            </p>
        </div>

        <a href="{{ route('nutrition.meal-logs.create') }}"
            class="btn btn-ft-primary">
            <i class="bi bi-plus-circle me-1"></i>
            Ghi nhận bữa ăn
        </a>
    </div>

    {{-- Thông báo khi chưa có hồ sơ sức khỏe --}}
    @if (!$healthProfile)
    <div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <i class="bi bi-info-circle me-1"></i>
            Bạn chưa thiết lập hồ sơ sức khỏe nên chưa có mục tiêu Calo hằng ngày.
        </div>

        <a href="{{ route('health.profile.edit') }}"
            class="btn btn-sm btn-ft-outline">
            Thiết lập hồ sơ sức khỏe
        </a>
    </div>
    @endif

    {{-- Tổng quan Calo --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <h5 class="fw-bold mb-1">Năng lượng tiêu thụ</h5>
                    <p class="text-muted mb-0 small">
                        Tổng lượng Calo từ các bữa ăn trong ngày.
                    </p>
                </div>

                <i class="bi bi-fire fs-2 text-warning"></i>
            </div>

            <div class="row align-items-center g-4">
                <div class="col-md-5">
                    <div class="d-flex align-items-baseline gap-2">
                        <h2 class="fw-bold mb-0">
                            {{ number_format((float) $nutritionTotals->calories, 0) }}
                        </h2>
                        <span class="text-muted">kcal đã tiêu thụ</span>
                    </div>

                    <div class="text-muted small mt-2">
                        Calo đốt từ tập luyện hôm nay:
                        <strong>{{ number_format($caloriesBurnedToday, 0) }} kcal</strong>
                    </div>

                    <div class="text-muted small mt-2">
                        Mục tiêu:
                        @if ($targetCalories !== null)
                        <strong>
                            {{ number_format((float) $targetCalories, 0) }} kcal
                        </strong>
                        @else
                        Chưa thiết lập
                        @endif
                    </div>
                </div>

                <div class="col-md-7">
                    @if ($targetCalories !== null && (float) $targetCalories > 0)
                    @php
                    $progressWidth = min(max((float) $calorieProgress, 0), 100);
                    @endphp

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-semibold">Tiến độ mục tiêu</span>
                        <span class="fw-bold">
                            {{ number_format((float) $calorieProgress, 1) }}%
                        </span>
                    </div>

                    <div class="progress" role="progressbar"
                        aria-label="Tiến độ Calo"
                        aria-valuenow="{{ $progressWidth }}"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        style="height: 14px;">
                        <div class="progress-bar"
                            style="width: {{ $progressWidth }}%">
                        </div>
                    </div>

                    <p class="text-muted small mt-2 mb-0">
                        @if ($calorieProgress < 100)
                            Bạn còn
                            {{ number_format(max((float) $targetCalories - (float) $nutritionTotals->calories, 0), 0) }}
                            kcal để đạt mục tiêu.
                            @else
                            Bạn đã đạt hoặc vượt mục tiêu Calo trong ngày.
                            @endif
                            </p>
                            @else
                            <div class="alert alert-light border mb-0">
                                {{ $healthProfile ? 'Chưa có mục tiêu phù hợp để hiển thị.' : 'Hãy thiết lập hồ sơ sức khỏe để theo dõi tiến độ Calo.' }}
                            </div>
                            @endif
                </div>
            </div>

        </div>
    </div>

    {{-- Tổng quan các chất dinh dưỡng --}}
    <div class="row g-3 mb-4">

        {{-- Protein --}}
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-muted fw-semibold">Protein</span>
                        <i class="bi bi-egg fs-4 text-primary"></i>
                    </div>

                    <h4 class="fw-bold mb-0">
                        {{ number_format((float) $nutritionTotals->protein, 2) }}g
                    </h4>
                    <small class="text-muted">Tổng Protein hôm nay</small>
                </div>
            </div>
        </div>

        {{-- Carb --}}
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-muted fw-semibold">Carbohydrate</span>
                        <i class="bi bi-basket fs-4 text-success"></i>
                    </div>

                    <h4 class="fw-bold mb-0">
                        {{ number_format((float) $nutritionTotals->carb, 2) }}g
                    </h4>
                    <small class="text-muted">Tổng Carb hôm nay</small>
                </div>
            </div>
        </div>

        {{-- Fat --}}
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-muted fw-semibold">Fat</span>
                        <i class="bi bi-droplet-half fs-4 text-warning"></i>
                    </div>

                    <h4 class="fw-bold mb-0">
                        {{ number_format((float) $nutritionTotals->fat, 2) }}g
                    </h4>
                    <small class="text-muted">Tổng Fat hôm nay</small>
                </div>
            </div>
        </div>


        {{-- Thông tin sức khỏe cá nhân --}}
        @php
        $currentWeight = $latestWeight?->weight_kg
        ?? $healthProfile?->current_weight_kg;
        @endphp

        <div class="mb-4">

            <div class="mb-3">
                <h5 class="fw-bold mb-1">Thông tin sức khỏe</h5>
                <p class="text-muted small mb-0">
                    Các chỉ số được tổng hợp từ hồ sơ sức khỏe và nhật ký cân nặng.
                </p>
            </div>

            <div class="row g-3">

                {{-- Chiều cao --}}
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="text-muted fw-semibold">Chiều cao</span>
                                <i class="bi bi-rulers fs-4 text-primary"></i>
                            </div>

                            @if ($healthProfile && $healthProfile->height_cm !== null)
                            <h4 class="fw-bold mb-0">
                                {{ number_format($healthProfile->height_cm, 1) }} cm
                            </h4>
                            @else
                            <h6 class="text-muted mb-0">Chưa thiết lập</h6>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Cân nặng hiện tại --}}
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="text-muted fw-semibold">Cân nặng hiện tại</span>
                                <i class="bi bi-person-standing fs-4 text-success"></i>
                            </div>

                            @if ($currentWeight !== null)
                            <h4 class="fw-bold mb-0">
                                {{ number_format((float) $currentWeight, 1) }} kg
                            </h4>
                            @else
                            <h6 class="text-muted mb-0">Chưa có dữ liệu</h6>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- BMI --}}
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="text-muted fw-semibold">Chỉ số BMI</span>
                                <i class="bi bi-activity fs-4 text-info"></i>
                            </div>

                            @if ($healthProfile && $healthProfile->bmi !== null)
                            <h4 class="fw-bold mb-0">
                                {{ number_format($healthProfile->bmi, 1) }}
                            </h4>
                            @else
                            <h6 class="text-muted mb-0">Chưa có dữ liệu</h6>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Mục tiêu cân nặng --}}
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="text-muted fw-semibold">Mục tiêu cân nặng</span>
                                <i class="bi bi-bullseye fs-4 text-warning"></i>
                            </div>

                            @if ($healthProfile && $healthProfile->target_weight_kg !== null)
                            <h4 class="fw-bold mb-0">
                                {{ number_format($healthProfile->target_weight_kg, 1) }} kg
                            </h4>
                            @else
                            <h6 class="text-muted mb-0">Chưa thiết lập</h6>
                            @endif
                        </div>
                    </div>
                </div>

            </div>

            {{-- Liên kết quản lý sức khỏe --}}
            <div class="d-flex flex-wrap gap-2 mt-3">
                <a href="{{ route('health.profile.edit') }}"
                    class="btn btn-sm btn-ft-outline">
                    <i class="bi bi-person-heart me-1"></i>
                    Hồ sơ sức khỏe
                </a>

                <a href="{{ route('health.weights.index') }}"
                    class="btn btn-sm btn-ft-outline">
                    <i class="bi bi-graph-down-arrow me-1"></i>
                    Nhật ký cân nặng
                </a>
            </div>

        </div>

    </div>


    {{-- Theo dõi lượng nước uống --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">

            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="fw-bold mb-1">Theo dõi uống nước</h5>
                    <p class="text-muted small mb-0">
                        Tổng hợp lượng nước đã uống trong ngày.
                    </p>
                </div>

                <i class="bi bi-droplet-half fs-2 text-primary"></i>
            </div>

            <div class="row align-items-center g-4">

                {{-- Tổng lượng nước đã uống --}}
                <div class="col-md-5">
                    <div class="d-flex align-items-baseline gap-2">
                        <h2 class="fw-bold mb-0">
                            {{ number_format($todayWaterTotal) }}
                        </h2>
                        <span class="text-muted">ml đã uống</span>
                    </div>

                    <div class="text-muted small mt-2">
                        Mục tiêu:

                        @if ($waterGoal !== null)
                        <strong>
                            {{ number_format((int) $waterGoal) }} ml
                        </strong>
                        @else
                        Chưa thiết lập
                        @endif
                    </div>
                </div>

                {{-- Tiến độ uống nước --}}
                <div class="col-md-7">

                    @if ($waterGoal !== null && (int) $waterGoal > 0)

                    @php
                    $waterProgressWidth = min(
                    max((float) $waterProgress, 0),
                    100
                    );
                    @endphp

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-semibold">Tiến độ uống nước</span>

                        <span class="fw-bold">
                            {{ number_format((float) $waterProgress, 1) }}%
                        </span>
                    </div>

                    <div class="progress"
                        role="progressbar"
                        aria-label="Tiến độ uống nước"
                        aria-valuenow="{{ $waterProgressWidth }}"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        style="height: 14px;">

                        <div class="progress-bar"
                            style="width: {{ $waterProgressWidth }}%">
                        </div>
                    </div>

                    <p class="text-muted small mt-2 mb-0">
                        @if ($waterProgress < 100)
                            Bạn còn
                            {{ number_format(max((int) $waterGoal - $todayWaterTotal, 0)) }}
                            ml để đạt mục tiêu.
                            @else
                            Bạn đã đạt hoặc vượt mục tiêu uống nước trong ngày.
                            @endif
                            </p>

                            @else

                            <div class="alert alert-info mb-0">
                                <i class="bi bi-info-circle me-1"></i>
                                Bạn chưa thiết lập mục tiêu uống nước.

                                <div class="mt-2">
                                    <a href="{{ route('health.profile.edit') }}">
                                        Cập nhật hồ sơ sức khỏe
                                    </a>
                                </div>
                            </div>

                            @endif

                </div>
            </div>

            {{-- Liên kết quản lý nhật ký --}}
            <div class="d-flex flex-wrap gap-2 mt-4">

                <a href="{{ route('nutrition.water-logs.index') }}"
                    class="btn btn-sm btn-ft-outline">
                    <i class="bi bi-droplet me-1"></i>
                    Xem nhật ký uống nước
                </a>

                <a href="{{ route('nutrition.water-logs.create') }}"
                    class="btn btn-sm btn-ft-primary">
                    <i class="bi bi-plus-circle me-1"></i>
                    Ghi nhận uống nước
                </a>

            </div>

        </div>
    </div>

    {{-- Danh sách bữa ăn trong ngày --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="fw-bold mb-1">Bữa ăn hôm nay</h5>
                    <p class="text-muted small mb-0">
                        Các thực phẩm đã được ghi nhận trong ngày.
                    </p>
                </div>

                <a href="{{ route('nutrition.meal-logs.index') }}"
                    class="btn btn-sm btn-ft-outline">
                    Xem nhật ký
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Bữa ăn</th>
                            <th>Thực phẩm</th>
                            <th>Khẩu phần</th>
                            <th>Calo</th>
                            <th>Protein</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($todayMeals as $meal)
                        <tr>
                            <td>
                                @switch($meal->meal_type)
                                @case('breakfast')
                                Bữa sáng
                                @break

                                @case('lunch')
                                Bữa trưa
                                @break

                                @case('dinner')
                                Bữa tối
                                @break

                                @case('snack')
                                Bữa phụ
                                @break
                                @endswitch
                            </td>

                            <td class="fw-semibold">
                                {{ $meal->food->name ?? 'Không xác định' }}
                            </td>

                            <td>
                                {{ number_format($meal->quantity_g, 1) }}
                                {{ $meal->unit_at_log === '100ml' ? 'ml' : 'g' }}
                            </td>

                            <td>
                                {{ number_format($meal->calories, 2) }} kcal
                            </td>

                            <td>
                                {{ number_format($meal->protein, 2) }}g
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">
                                Chưa có bữa ăn nào được ghi nhận hôm nay.
                                <div class="mt-2">
                                    <a href="{{ route('nutrition.meal-logs.create') }}">
                                        Ghi nhận bữa ăn đầu tiên
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        </div>
    </div>

</div>

{{-- Biểu đồ theo dõi sức khỏe 7 ngày --}}
<div class="mb-4">
    <div class="mb-3">
        <h5 class="fw-bold mb-1">Biểu đồ theo dõi sức khỏe</h5>
        <p class="text-muted small mb-0">
            Theo dõi sự thay đổi cân nặng, Calo và lượng nước trong 7 ngày gần nhất.
        </p>
    </div>

    <div class="row g-4">

        {{-- Biểu đồ cân nặng --}}
        <div class="col-12 col-xl-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-3">Biến động cân nặng</h6>

                    <div style="height: 280px;">
                        <canvas id="weightChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        {{-- Biểu đồ Calo --}}
        <div class="col-12 col-xl-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-3">Calo nạp và calo đốt từ tập luyện</h6>

                    <div style="height: 280px;">
                        <canvas id="calorieChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        {{-- Biểu đồ nước --}}
        <div class="col-12 col-xl-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-3">Lượng nước đã uống</h6>

                    <div style="height: 280px;">
                        <canvas id="waterChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

{{-- Nạp Chart.js --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {

        // Dữ liệu lấy từ UserDashboardController.
        const labels = @json($chartLabels);
        const weightData = @json($weightChartData);
        const calorieData = @json($calorieChartData);
        const burnedData = @json($burnedChartData);
        const waterData = @json($waterChartData);

        // Cấu hình chung cho biểu đồ.
        const commonOptions = {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                intersect: false,
                mode: 'index'
            },
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        };

        // Biểu đồ cân nặng.
        new Chart(document.getElementById('weightChart'), {
            type: 'line',

            data: {
                labels: labels,

                datasets: [{
                    label: 'Cân nặng (kg)',
                    data: weightData,
                    borderColor: '#0d6efd',
                    backgroundColor: 'rgba(13, 110, 253, 0.12)',
                    fill: true,
                    tension: 0.3,
                    spanGaps: false
                }]
            },

            options: {
                ...commonOptions,

                scales: {
                    y: {
                        title: {
                            display: true,
                            text: 'Kg'
                        }
                    }
                }
            }
        });

        // Biểu đồ Calo nạp vào.
        new Chart(document.getElementById('calorieChart'), {
            type: 'bar',

            data: {
                labels: labels,

                datasets: [{
                    label: 'Calo nạp (kcal)',
                    data: calorieData,
                    backgroundColor: 'rgba(25, 135, 84, 0.7)',
                    borderRadius: 5
                }, {
                    label: 'Calo đốt từ tập luyện (kcal)',
                    data: burnedData,
                    backgroundColor: 'rgba(13, 110, 253, 0.65)',
                    borderRadius: 5
                }]
            },

            options: {
                ...commonOptions,

                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Kcal'
                        }
                    }
                }
            }
        });

        // Biểu đồ lượng nước.
        new Chart(document.getElementById('waterChart'), {
            type: 'bar',

            data: {
                labels: labels,

                datasets: [{
                    label: 'Nước uống (ml)',
                    data: waterData,
                    backgroundColor: 'rgba(13, 202, 240, 0.7)',
                    borderRadius: 5
                }]
            },

            options: {
                ...commonOptions,

                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'ml'
                        }
                    }
                }
            }
        });

    });
</script>

@endsection