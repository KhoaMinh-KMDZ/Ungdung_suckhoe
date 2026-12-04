@php
    $layout = ((auth()->user()->role ?? 'user') === 'coach' && session('workspace_area', 'coach') === 'coach')
        ? 'layouts.coach'
        : 'layouts.app';
@endphp

@extends($layout)

@section('title', 'Hồ sơ sức khỏe & Mục tiêu – FitTrack')
@section('page_title', 'Hồ sơ sức khỏe')

@section('content')
@php
    $user = $user ?? auth()->user();
    $profile = $profile ?? ($user?->healthProfile ?? null);

    $hasUpdateRoute = \Illuminate\Support\Facades\Route::has('health.profile.update');
    $updateAction = $hasUpdateRoute ? route('health.profile.update') : '#';

    $avatarUrl = ($user && !empty($user->avatar))
        ? asset('storage/' . ltrim($user->avatar, '/'))
        : asset('images/avatar-default.svg');

    $bmi = $metrics['bmi'] ?? ($profile->bmi ?? null);
    $bmr = $metrics['bmr'] ?? ($profile->bmr ?? null);
    $tdee = $metrics['tdee'] ?? ($profile->tdee ?? null);
    $targetCalories = $profile?->calorieTargetForDisplay();

    $bmiLabel = $metrics['bmi_label'] ?? null;
    $latestLog = $latestLog ?? null;
    $bmiTone = match ($bmiLabel) {
        'Bình thường' => 'success',
        'Béo phì' => 'danger',
        'Thiếu cân', 'Thừa cân' => 'warning',
        default => 'neutral',
    };

    $birthDateValue = old('birth_date', isset($profile->birth_date)
        ? (\Illuminate\Support\Carbon::parse($profile->birth_date)->format('Y-m-d'))
        : '');

    $birthDateValue = is_string($birthDateValue) ? $birthDateValue : '';
    $genderValue = old('gender', $profile->gender ?? '');
    $activityValue = old('activity_level', $profile->activity_level ?? 'light');
    $goalValue = old('goal', $profile->goal ?? 'maintain');

    $activityOptions = [
        'sedentary'   => 'Ít vận động (chủ yếu ngồi văn phòng)',
        'light'       => 'Vận động nhẹ (đi bộ, tập nhẹ 1–3 buổi/tuần)',
        'moderate'    => 'Vận động vừa (tập luyện 3–5 buổi/tuần)',
        'active'      => 'Năng động (tập chăm chỉ 6–7 buổi/tuần)',
        'very_active' => 'Rất năng động (tập cường độ cao / lao động nặng)',
    ];

    $goalOptions = [
        'lose'     => ['title' => 'Giảm cân', 'desc' => 'Thâm hụt khoảng 500 kcal/ngày so với TDEE', 'icon' => 'bi-arrow-down-circle'],
        'maintain' => ['title' => 'Giữ cân',  'desc' => 'Duy trì năng lượng cân bằng bằng mức TDEE', 'icon' => 'bi-pause-circle'],
        'gain'     => ['title' => 'Tăng cơ',  'desc' => 'Dư khoảng 300 kcal/ngày kết hợp tập kháng lực', 'icon' => 'bi-arrow-up-circle'],
    ];
@endphp

{{-- =====================================================================
     KHU KẾT QUẢ CHỈ SỐ SỨC KHỎE (BMI, BMR, TDEE, CALO MỤC TIÊU)
     ===================================================================== --}}
@if (!$profile)
    <div class="ft-card p-3 p-sm-4 mb-4" style="background: linear-gradient(135deg, #edf7f1 0%, #ffffff 100%); border-color: rgba(22,138,91,0.28);">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div class="d-flex align-items-start gap-3 min-w-0">
                <span class="ft-stat-icon ft-badge-success"><i class="bi bi-sparkles" aria-hidden="true"></i></span>
                <div class="min-w-0">
                    <h2 class="h5 fw-bold mb-1">Chào mừng! Bạn chưa thiết lập hồ sơ sức khỏe</h2>
                    <p class="small text-muted mb-0 ft-text-wrap">
                        Hãy điền chiều cao, cân nặng, mức độ vận động và mục tiêu ở bên dưới. Sau khi lưu, hệ thống sẽ tính cho bạn 4 chỉ số: <strong>BMI, BMR, TDEE</strong> và <strong>Calo mục tiêu</strong>.
                    </p>
                </div>
            </div>
            <a href="#formHoSoSucKhoe" class="btn btn-ft-primary flex-shrink-0">
                <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Thiết lập hồ sơ
            </a>
        </div>
    </div>
@else
    <div class="mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div class="min-w-0">
                <h2 class="h5 fw-bold mb-0">Chỉ số cơ thể của bạn</h2>
                <p class="small text-muted mb-0">Các chỉ số sức khỏe được tính dựa trên thông tin hồ sơ hiện tại của bạn.</p>
            </div>
            @if (\Illuminate\Support\Facades\Route::has('health.weights.index'))
                <a href="{{ route('health.weights.index') }}" class="btn btn-ft-soft btn-sm">
                    <i class="bi bi-graph-down-arrow me-1" aria-hidden="true"></i>Xem biểu đồ cân nặng
                </a>
            @endif
        </div>

        <div class="row g-3">
            <div class="col-12 col-sm-6 col-xl-3">
                <x-stat-card
                    label="Chỉ số BMI"
                    :value="$bmi !== null ? number_format((float) $bmi, 1) : null"
                    :unit="$bmi !== null ? 'kg/m²' : null"
                    icon="bi-heart-pulse"
                    :tone="$bmiTone">
                    @if ($bmiLabel)
                        <div class="mt-2"><x-status-badge :type="$bmiTone" :label="$bmiLabel" /></div>
                    @endif
                </x-stat-card>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <x-stat-card
                    label="Chuyển hóa cơ bản (BMR)"
                    :value="$bmr !== null ? number_format((float) $bmr, 0, ',', '.') : null"
                    :unit="$bmr !== null ? 'kcal/ngày' : null"
                    hint="Năng lượng tiêu hao khi nghỉ ngơi"
                    icon="bi-fire"
                    tone="teal"
                />
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <x-stat-card
                    label="Tổng tiêu hao (TDEE)"
                    :value="$tdee !== null ? number_format((float) $tdee, 0, ',', '.') : null"
                    :unit="$tdee !== null ? 'kcal/ngày' : null"
                    hint="Bao gồm mức độ vận động hằng ngày"
                    icon="bi-lightning-charge"
                    tone="warning"
                />
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <x-stat-card
                    label="Calo mục tiêu"
                    :value="$targetCalories !== null ? number_format((float) $targetCalories, 0, ',', '.') : null"
                    :unit="$targetCalories !== null ? 'kcal/ngày' : null"
                    :hint="$targetCalories !== null ? 'Ước tính để tham khảo' : 'Chưa có mục tiêu phù hợp để hiển thị.'"
                    icon="bi-bullseye"
                    tone="success"
                />
            </div>
        </div>
    </div>
@endif

{{-- =====================================================================
     BIỂU MẪU CẬP NHẬT HỒ SƠ SỨC KHỎE (3 NHÓM RÕ RÀNG)
     ===================================================================== --}}
@if (!$hasUpdateRoute)
    <div class="ft-pending-banner mb-3" role="status">
        <i class="bi bi-hourglass-split mt-1 flex-shrink-0" aria-hidden="true"></i>
        <span><strong>Chờ tích hợp:</strong> Biểu mẫu hồ sơ đang chờ kết nối hệ thống nên nút Lưu thay đổi đang tạm khóa.</span>
    </div>
@endif

@if ($errors->any())
    <div class="ft-alert ft-alert-danger small mb-3" role="alert">
        <i class="bi bi-exclamation-octagon-fill me-1" aria-hidden="true"></i>
        <strong>Vui lòng kiểm tra lại thông tin:</strong> Một số trường chưa hợp lệ được đánh dấu ngay bên dưới.
    </div>
@endif

<form id="formHoSoSucKhoe"
      method="POST"
      action="{{ $updateAction }}"
      enctype="multipart/form-data"
      data-submit-loading
      novalidate>
    @csrf
    @method('PUT')

    <div class="row g-3 g-md-4">
        {{-- NHÓM 1: THÔNG TIN CÁ NHÂN --}}
        <div class="col-12">
            <div class="ft-card p-3 p-sm-4">
                <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                    <i class="bi bi-person-badge text-success fs-5" aria-hidden="true"></i>
                    <h2 class="h6 fw-bold mb-0">1. Thông tin cá nhân</h2>
                </div>

                <div class="row g-3 g-md-4 align-items-center">
                    {{-- Avatar upload + live preview (users.avatar) — dùng được hoàn toàn bằng bàn phím --}}
                    <div class="col-md-5 col-lg-4">
                        <div class="d-flex flex-wrap flex-sm-nowrap align-items-center gap-3">
                            <img id="ftAvatarPreview"
                                 src="{{ $avatarUrl }}"
                                 alt="Ảnh đại diện hiện tại"
                                 onerror="this.src='{{ asset('images/avatar-default.svg') }}'"
                                 class="ft-avatar-preview flex-shrink-0">
                            <div class="min-w-0">
                                <div class="ft-file-upload-wrap">
                                    <input type="file"
                                           id="avatarInput"
                                           name="avatar"
                                           accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                           data-avatar-input="ftAvatarPreview"
                                           aria-describedby="avatarUploadHelp ftAvatarPreview-error"
                                           class="visually-hidden">
                                    <label for="avatarInput" class="btn btn-ft-outline btn-sm mb-1 ft-file-upload-label">
                                        <i class="bi bi-camera me-1" aria-hidden="true"></i>Chọn ảnh đại diện
                                    </label>
                                </div>
                                <div id="avatarUploadHelp" class="text-muted ft-text-wrap" style="font-size: 0.76rem;">
                                    JPG, PNG hoặc WEBP • tối đa 2MB
                                </div>
                                <div id="ftAvatarPreview-error" class="text-danger small mt-1 ft-text-wrap" role="alert"></div>
                                @error('avatar')
                                    <div class="text-danger small mt-1 ft-text-wrap" role="alert">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="col-md-7 col-lg-8">
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <x-form-field
                                    name="birth_date"
                                    label="Ngày sinh"
                                    type="date"
                                    :value="$birthDateValue"
                                    :required="true"
                                />
                            </div>
                            <div class="col-sm-6">
                                <div class="mb-3">
                                    <label for="genderSelect" class="form-label fw-semibold small mb-1">
                                        Giới tính <span class="text-danger" aria-hidden="true">*</span>
                                    </label>
                                    <select id="genderSelect"
                                            name="gender"
                                            class="form-select @error('gender') is-invalid @enderror"
                                            @error('gender') aria-invalid="true" @enderror
                                            required>
                                        <option value="">-- Chọn giới tính --</option>
                                        <option value="male" @selected($genderValue === 'male')>Nam</option>
                                        <option value="female" @selected($genderValue === 'female')>Nữ</option>
                                    </select>
                                    @error('gender')
                                        <div class="invalid-feedback d-block small mt-1" role="alert">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- NHÓM 2: CHỈ SỐ CƠ THỂ --}}
        <div class="col-lg-6">
            <div class="ft-card p-3 p-sm-4 h-100">
                <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                    <i class="bi bi-rulers text-success fs-5" aria-hidden="true"></i>
                    <h2 class="h6 fw-bold mb-0">2. Chỉ số cơ thể</h2>
                </div>

                <div class="row g-3">
                    <div class="col-sm-6">
                        <x-form-field
                            name="height_cm"
                            label="Chiều cao"
                            type="number"
                            step="0.1"
                            min="100"
                            max="250"
                            unit="cm"
                            placeholder="172.0"
                            :value="$profile->height_cm ?? ''"
                            :required="true"
                        />
                    </div>
                    <div class="col-sm-6">
                        <x-form-field
                            name="current_weight_kg"
                            label="Cân nặng hiện tại"
                            type="number"
                            step="0.1"
                            min="20"
                            max="300"
                            unit="kg"
                            placeholder="75.0"
                            :value="$latestLog?->weight_kg ?? $profile?->current_weight_kg ?? ''"
                            :keep-old="$latestLog === null"
                            :required="$latestLog === null"
                            :readonly="$latestLog !== null"
                        />
                        @if ($latestLog)
                            <p class="small text-muted mt-n2">
                                Lần đo {{ $latestLog->log_date->format('d/m/Y') }}.
                                <a href="{{ route('health.weights.index') }}">Cập nhật ở nhật ký cân nặng</a>
                            </p>
                        @endif
                    </div>
                </div>

                <div class="mb-0">
                    <label for="activityLevelSelect" class="form-label fw-semibold small mb-1">
                        Mức độ vận động hằng ngày <span class="text-danger" aria-hidden="true">*</span>
                    </label>
                    <select id="activityLevelSelect"
                            name="activity_level"
                            class="form-select @error('activity_level') is-invalid @enderror"
                            @error('activity_level') aria-invalid="true" @enderror
                            required>
                        @foreach ($activityOptions as $val => $text)
                            <option value="{{ $val }}" @selected($activityValue === $val)>{{ $text }}</option>
                        @endforeach
                    </select>
                    @error('activity_level')
                        <div class="invalid-feedback d-block small mt-1" role="alert">{{ $message }}</div>
                    @enderror
                    <div class="form-text small text-muted">Giúp ước tính tổng năng lượng tiêu hao (TDEE) hằng ngày của bạn.</div>
                </div>
            </div>
        </div>

        {{-- NHÓM 3: MỤC TIÊU --}}
        <div class="col-lg-6">
            <div class="ft-card p-3 p-sm-4 h-100">
                <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                    <i class="bi bi-bullseye text-success fs-5" aria-hidden="true"></i>
                    <h2 class="h6 fw-bold mb-0">3. Mục tiêu cá nhân</h2>
                </div>

                <div class="row g-3">
                    <div class="col-sm-6">
                        <x-form-field
                            name="target_weight_kg"
                            label="Cân nặng mục tiêu"
                            type="number"
                            step="0.1"
                            min="20"
                            max="300"
                            unit="kg"
                            placeholder="70.0"
                            :value="$profile->target_weight_kg ?? ''"
                            :required="true"
                        />
                    </div>
                    <div class="col-sm-6">
                        <x-form-field
                            name="water_goal_ml"
                            label="Mục tiêu uống nước"
                            type="number"
                            step="1"
                            min="500"
                            max="10000"
                            unit="ml"
                            placeholder="2000"
                            :value="$profile->water_goal_ml ?? 2000"
                            hint="Khuyến nghị phổ biến: 2000 – 2500 ml/ngày"
                            :required="true"
                        />
                    </div>
                </div>

                <div>
                    <span class="form-label fw-semibold small d-block mb-2">
                        Mục tiêu chính <span class="text-danger" aria-hidden="true">*</span>
                    </span>
                    <div class="row g-2">
                        @foreach ($goalOptions as $val => $meta)
                            <div class="col-12 col-sm-4">
                                <input type="radio"
                                       class="btn-check"
                                       name="goal"
                                       id="goal_{{ $val }}"
                                       value="{{ $val }}"
                                       @checked($goalValue === $val)
                                       required>
                                <label class="btn btn-ft-outline w-100 text-start p-2.5 h-100 d-flex flex-column justify-content-between"
                                       for="goal_{{ $val }}">
                                    <span class="fw-semibold small d-flex align-items-center gap-1">
                                        <i class="bi {{ $meta['icon'] }}" aria-hidden="true"></i>{{ $meta['title'] }}
                                    </span>
                                    <span class="text-muted mt-1 ft-text-wrap" style="font-size: 0.74rem; line-height: 1.35;">{{ $meta['desc'] }}</span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                    @error('goal')
                        <div class="invalid-feedback d-block small mt-1" role="alert">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>

        {{-- ACTION BAR --}}
        <div class="col-12">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-1">
                <span class="small text-muted ft-text-wrap">
                    <i class="bi bi-lock me-1" aria-hidden="true"></i>Hồ sơ sức khỏe chỉ hiển thị riêng cho tài khoản của bạn.
                </span>
                <button type="submit"
                        class="btn btn-ft-primary px-4 py-2"
                        @disabled(!$hasUpdateRoute)
                        @if(!$hasUpdateRoute) data-pending-submit="1" aria-disabled="true" @endif>
                    <span class="btn-label">
                        <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>{{ $hasUpdateRoute ? 'Lưu thay đổi' : 'Lưu thay đổi (Chờ tích hợp)' }}
                    </span>
                    <span class="btn-spinner" aria-hidden="true">
                        <span class="spinner-border spinner-border-sm"></span>
                        <span>Đang lưu...</span>
                    </span>
                </button>
            </div>
        </div>
    </div>
</form>
@endsection
