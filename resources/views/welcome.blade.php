@extends('layouts.app')

@section('title', 'FitTrack – Theo dõi sức khỏe, cân nặng & tập luyện mỗi ngày')
@section('public_layout', '1')

@section('content')
@php
    $registerUrl = \Illuminate\Support\Facades\Route::has('register') ? route('register') : '#cong-cu-bmi';
    $loginUrl = \Illuminate\Support\Facades\Route::has('login') ? route('login') : '#';
@endphp

{{-- =====================================================================
     HERO SECTION
     ===================================================================== --}}
<section class="ft-hero">
    <div class="ft-hero-blob ft-hero-blob--one" aria-hidden="true"></div>
    <div class="ft-hero-blob ft-hero-blob--two" aria-hidden="true"></div>

    <div class="container position-relative" style="z-index: 1;">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-lg-6 ft-reveal">
                <span class="ft-role-pill ft-badge-success mb-3">
                    <i class="bi bi-heart-pulse" aria-hidden="true"></i>
                    Chăm sóc sức khỏe hằng ngày • Dễ dùng cho người mới
                </span>
                <h1 class="display-5 fw-bold mb-3" style="letter-spacing: -0.025em; line-height: 1.18;">
                    Theo dõi cân nặng, mục tiêu và nhịp tập luyện <span style="color: var(--ft-primary);">nhẹ nhàng mỗi ngày</span>
                </h1>
                <p class="lead fs-6 text-muted mb-4" style="max-width: 520px;">
                    FitTrack giúp bạn nắm rõ chỉ số BMI, BMR, TDEE, ghi nhanh cân nặng hằng ngày và nhìn thấy tiến độ thay đổi qua biểu đồ rõ ràng — dù bạn đi bộ, tập giãn cơ tại nhà hay theo giáo án cùng huấn luyện viên.
                </p>

                @auth
                    <p class="fw-semibold mb-2">Xin chào, {{ auth()->user()->name }}!</p>
                @endauth
                <div class="d-flex flex-wrap gap-2 mb-4">
                    @auth
                        @if (auth()->user()->role === \App\Models\User::ROLE_ADMIN)
                            <a href="{{ route('admin.dashboard') }}" class="btn btn-ft-primary btn-lg px-4 fs-6">Trang quản trị</a>
                        @endif
                        <a href="{{ route('health.profile.edit') }}" class="btn btn-ft-primary btn-lg px-4 fs-6">Hồ sơ sức khỏe</a>
                        <a href="{{ route('health.weights.index') }}" class="btn btn-ft-outline btn-lg px-4 fs-6">Nhật ký cân nặng</a>
                        <a href="{{ route('password.change') }}" class="btn btn-ft-primary btn-lg px-4 fs-6">
                            Đổi mật khẩu
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="m-0">
                            @csrf
                            <button type="submit" class="btn btn-ft-outline btn-lg px-4 fs-6">Đăng xuất</button>
                        </form>
                    @else
                        <a href="{{ $registerUrl }}" class="btn btn-ft-primary btn-lg px-4 fs-6">
                            Bắt đầu miễn phí <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                        </a>
                    @endauth
                    <a href="#cong-cu-bmi" class="btn btn-ft-outline btn-lg px-4 fs-6">
                        <i class="bi bi-calculator me-1" aria-hidden="true"></i>Thử tính BMI ngay
                    </a>
                </div>

                {{-- Mini summary metrics (minh họa) --}}
                <div class="row g-3 pt-2" style="max-width: 470px;">
                    <div class="col-4">
                        <div class="fw-bold fs-4 ft-num" data-countup="36" data-suffix="+">36+</div>
                        <div class="small text-muted">Bài tập đa dạng</div>
                    </div>
                    <div class="col-4">
                        <div class="fw-bold fs-4 ft-num" data-countup="47" data-suffix="+">47+</div>
                        <div class="small text-muted">Món ăn Việt Nam</div>
                    </div>
                    <div class="col-4">
                        <div class="fw-bold fs-4 ft-num" data-countup="3" data-suffix=" bước">3 bước</div>
                        <div class="small text-muted">Để bắt đầu ngay</div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6 ft-reveal ft-delay-1">
                <div class="ft-hero-media">
                    <img src="{{ asset('images/hero-wellness.jpg') }}"
                         alt="Minh họa người tập giãn cơ buổi sáng tại nhà cùng FitTrack"
                         onerror="this.src='{{ asset('images/placeholder-wellness.svg') }}'">

                    {{-- Floating progress card (dữ liệu minh họa) --}}
                    <div class="ft-hero-float-card">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                            <span class="small fw-semibold">Tiến độ 7 ngày <span class="text-muted fw-normal">(Dữ liệu minh họa)</span></span>
                            <span class="ft-role-pill ft-badge-success py-0 px-2" style="font-size: 0.72rem;">-1.2 kg</span>
                        </div>
                        <div class="d-flex align-items-baseline gap-2 mb-2">
                            <span class="fs-4 fw-bold ft-num">75.0 kg</span>
                            <span class="small text-muted">Mục tiêu 70.0 kg</span>
                        </div>
                        <svg viewBox="0 0 180 42" width="100%" height="36" aria-hidden="true">
                            <line x1="2" y1="34" x2="178" y2="34" stroke="#c96f0b" stroke-width="1.5" stroke-dasharray="4 4"/>
                            <path class="ft-sparkline-path"
                                  d="M6 10 L34 14 L62 17 L90 20 L118 22 L146 25 L174 28"
                                  fill="none" stroke="#168a5b" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- =====================================================================
     HƯỚNG DẪN 3 BƯỚC
     ===================================================================== --}}
<section id="huong-dan" class="py-5 bg-white border-top border-bottom">
    <div class="container">
        <div class="text-center mx-auto mb-5 ft-reveal" style="max-width: 600px;">
            <span class="ft-role-pill ft-badge-teal mb-2">Đơn giản ngay từ ngày đầu</span>
            <h2 class="h3 fw-bold mb-2">Ba bước xây dựng thói quen sống khỏe</h2>
            <p class="text-muted mb-0">Không cần thiết bị đeo phức tạp. Chỉ mất 2 phút mỗi ngày để hiểu cơ thể mình hơn.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-4 ft-reveal">
                <div class="ft-card ft-card-hover p-4 h-100">
                    <div class="ft-step-number mb-3">01</div>
                    <h3 class="h5 fw-bold mb-2">Thiết lập hồ sơ</h3>
                    <p class="text-muted small mb-0">
                        Nhập chiều cao, cân nặng, mức độ vận động và mục tiêu (giảm cân, giữ cân hoặc tăng cơ). Hệ thống tự tính BMI, BMR, TDEE và mức calo khuyến nghị.
                    </p>
                </div>
            </div>
            <div class="col-md-4 ft-reveal ft-delay-1">
                <div class="ft-card ft-card-hover p-4 h-100">
                    <div class="ft-step-number mb-3">02</div>
                    <h3 class="h5 fw-bold mb-2">Ghi nhật ký</h3>
                    <p class="text-muted small mb-0">
                        Cập nhật cân nặng, bữa ăn, lượng nước uống và các buổi đi bộ, yoga hoặc tập nhẹ chỉ với vài thao tác nhanh trên điện thoại hay máy tính.
                    </p>
                </div>
            </div>
            <div class="col-md-4 ft-reveal ft-delay-2">
                <div class="ft-card ft-card-hover p-4 h-100">
                    <div class="ft-step-number mb-3">03</div>
                    <h3 class="h5 fw-bold mb-2">Xem tiến độ</h3>
                    <p class="text-muted small mb-0">
                        Quan sát đường biểu đồ cân nặng tiến gần mục tiêu từng tuần và tổng hợp calo nạp – đốt để điều chỉnh thói quen kịp thời.
                    </p>
                </div>
            </div>
        </div>

        @guest
            <div class="text-center mt-4 pt-2 ft-reveal">
                <a href="{{ $registerUrl }}" class="btn btn-ft-primary px-4 py-2">
                    Tạo tài khoản và bắt đầu ngay <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                </a>
            </div>
        @endguest
    </div>
</section>

{{-- =====================================================================
     CÔNG CỤ TÍNH NHANH BMI (KHÁCH THỬ NGAY - CLIENT-ONLY)
     ===================================================================== --}}
<section id="cong-cu-bmi" class="py-5">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-5 ft-reveal">
                <span class="ft-role-pill ft-badge-warning mb-2">
                    <i class="bi bi-lightning-charge" aria-hidden="true"></i>Không cần đăng nhập
                </span>
                <h2 class="h3 fw-bold mb-3">Tính nhanh chỉ số BMI của bạn</h2>
                <p class="text-muted mb-3">
                    Nhập chiều cao (cm) và cân nặng (kg) để xem phân loại BMI ngay lập tức. Kết quả giúp bạn hình dung điểm xuất phát trước khi đặt mục tiêu cá nhân.
                </p>
                <div class="small text-muted d-flex align-items-start gap-2 p-3 rounded-3 bg-white border">
                    <i class="bi bi-shield-check text-success mt-1 flex-shrink-0" aria-hidden="true"></i>
                    <span>
                        <strong>Lưu ý tham khảo:</strong> Chỉ số BMI chỉ mang tính tham khảo ban đầu. Dữ liệu bạn tính thử ở đây chỉ hiển thị ngay trên trình duyệt và không lưu vào máy chủ.
                    </span>
                </div>
            </div>

            <div class="col-lg-7 ft-reveal ft-delay-1">
                <div class="ft-card p-4 p-md-4">
                    <form id="ftBmiForm" novalidate>
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label for="bmiHeightCm" class="form-label fw-semibold small mb-1">Chiều cao</label>
                                <div class="input-group">
                                    <input type="number" step="0.1" min="80" max="250" id="bmiHeightCm"
                                           class="form-control ft-num" placeholder="Ví dụ: 172" required>
                                    <span class="input-group-text bg-light text-muted small fw-semibold">cm</span>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <label for="bmiWeightKg" class="form-label fw-semibold small mb-1">Cân nặng</label>
                                <div class="input-group">
                                    <input type="number" step="0.1" min="20" max="300" id="bmiWeightKg"
                                           class="form-control ft-num" placeholder="Ví dụ: 68" required>
                                    <span class="input-group-text bg-light text-muted small fw-semibold">kg</span>
                                </div>
                            </div>
                        </div>

                        <div id="bmiError" class="ft-alert ft-alert-danger small mt-3 d-none" role="alert"></div>

                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                            <button type="submit" class="btn btn-ft-primary px-4">
                                <i class="bi bi-calculator me-1" aria-hidden="true"></i>Tính BMI
                            </button>
                            <span class="small text-muted">Công thức: cân nặng (kg) / chiều cao² (m)</span>
                        </div>
                    </form>

                    {{-- Trạng thái chưa tính --}}
                    <div id="bmiEmptyNotice" class="mt-4 pt-3 border-top">
                        <div class="p-3 rounded-3 small text-muted d-flex align-items-center gap-2" style="background-color: var(--ft-surface);">
                            <i class="bi bi-info-circle text-success flex-shrink-0" aria-hidden="true"></i>
                            <span>Nhập chiều cao (cm) và cân nặng (kg) rồi bấm <strong>Tính BMI</strong> để xem kết quả tham khảo ngay trên màn hình.</span>
                        </div>
                    </div>

                    {{-- Result box (ẩn cho tới khi bấm Tính BMI hợp lệ) --}}
                    <div id="bmiResultCard" class="mt-4 pt-3 border-top d-none" aria-live="polite">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                            <div>
                                <div class="small text-muted">Kết quả BMI tham khảo</div>
                                <div class="d-flex align-items-baseline gap-2">
                                    <span id="bmiResultValue" class="display-6 fw-bold ft-num" style="color: var(--ft-primary);">23.0</span>
                                    <span class="small text-muted">kg/m²</span>
                                </div>
                            </div>
                            <span id="bmiResultBadge" class="ft-role-pill ft-badge-success">Bình thường</span>
                        </div>

                        <div class="ft-bmi-scale mb-2" aria-hidden="true">
                            <span style="width: 22%; background: #f59e0b;"></span>
                            <span style="width: 33%; background: #168a5b;"></span>
                            <span style="width: 23%; background: #f97316;"></span>
                            <span style="width: 22%; background: #dc4c4c;"></span>
                        </div>
                        <div class="d-flex justify-content-between text-muted mb-3" style="font-size: 0.72rem;">
                            <span>&lt;18.5 Thiếu cân</span>
                            <span>18.5–24.9 Bình thường</span>
                            <span>25–29.9 Thừa cân</span>
                            <span>≥30 Béo phì</span>
                        </div>

                        <p id="bmiResultDesc" class="small text-muted mb-3">
                            Chỉ số cơ thể đang ở vùng cân đối. Duy trì vận động đều đặn và chế độ ăn đủ chất sẽ giúp giữ phong độ bền vững.
                        </p>

                        @guest
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 rounded-3" style="background-color: var(--ft-surface);">
                                <span class="small fw-medium">Muốn tính thêm BMR, TDEE và lưu biểu đồ cân nặng theo ngày?</span>
                                <a href="{{ $registerUrl }}" class="btn btn-ft-soft btn-sm">Tạo hồ sơ miễn phí</a>
                            </div>
                        @endguest
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- =====================================================================
     TÍNH NĂNG CHÍNH
     ===================================================================== --}}
<section id="tinh-nang" class="py-5 bg-white border-top">
    <div class="container">
        <div class="text-center mx-auto mb-5 ft-reveal" style="max-width: 620px;">
            <h2 class="h3 fw-bold mb-2">Mọi công cụ theo dõi sức khỏe trong một nơi</h2>
            <p class="text-muted mb-0">Thiết kế gọn gàng cho cả người tập cá nhân, huấn luyện viên và quản trị viên.</p>
        </div>

        <div class="row g-3 g-md-4">
            <div class="col-sm-6 col-lg-3 ft-reveal">
                <div class="ft-card ft-card-hover p-4 h-100">
                    <span class="ft-stat-icon ft-badge-success mb-3"><i class="bi bi-person-heart" aria-hidden="true"></i></span>
                    <h3 class="h6 fw-bold mb-2">Hồ sơ &amp; Chỉ số</h3>
                    <p class="small text-muted mb-0">Tự động tính BMI, BMR, TDEE và lượng calo mục tiêu theo thông số cơ thể của bạn.</p>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3 ft-reveal ft-delay-1">
                <div class="ft-card ft-card-hover p-4 h-100">
                    <span class="ft-stat-icon ft-badge-teal mb-3"><i class="bi bi-graph-down-arrow" aria-hidden="true"></i></span>
                    <h3 class="h6 fw-bold mb-2">Biểu đồ cân nặng</h3>
                    <p class="small text-muted mb-0">Ghi số đo mỗi ngày, so sánh trực tiếp đường cân nặng thực tế với mục tiêu đề ra.</p>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3 ft-reveal ft-delay-2">
                <div class="ft-card ft-card-hover p-4 h-100">
                    <span class="ft-stat-icon ft-badge-warning mb-3"><i class="bi bi-calendar2-week" aria-hidden="true"></i></span>
                    <h3 class="h6 fw-bold mb-2">Tập luyện &amp; Giáo án</h3>
                    <p class="small text-muted mb-0">Tra cứu bài tập đi bộ, yoga, giãn cơ, tập tại nhà và theo dõi tiến độ giáo án của Coach.</p>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3 ft-reveal ft-delay-3">
                <div class="ft-card ft-card-hover p-4 h-100">
                    <span class="ft-stat-icon ft-badge-success mb-3"><i class="bi bi-droplet" aria-hidden="true"></i></span>
                    <h3 class="h6 fw-bold mb-2">Dinh dưỡng &amp; Nước</h3>
                    <p class="small text-muted mb-0">Ghi bữa ăn món Việt, cộng Calo/Macro tự động và theo dõi mục tiêu uống nước mỗi ngày.</p>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
