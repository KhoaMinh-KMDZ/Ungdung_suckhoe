@extends('layouts.coach')

@php($editing = $plan->exists)

@section('title', $editing ? 'Sửa giáo án' : 'Tạo giáo án mới')
@section('page_title', $editing ? 'Sửa giáo án' : 'Tạo giáo án mới')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST" action="{{ $editing ? route('coach.workout-plans.update', $plan) : route('coach.workout-plans.store') }}" enctype="multipart/form-data">
            @csrf

            @if ($editing)
                @method('PUT')
            @endif

            <x-form-field name="name" label="Tên giáo án" :value="$plan->name" maxlength="150" required />

            <div class="mb-3">
                <label for="description" class="form-label">Mô tả</label>
                <textarea id="description" name="description" class="form-control" rows="3" maxlength="10000">{{ old('description', $plan->description) }}</textarea>
                @error('description')
                    <div class="text-danger small">{{ $message }}</div>
                @enderror
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="level" class="form-label">Trình độ</label>
                    <select id="level" name="level" class="form-select" required>
                        @foreach ($levels as $value => $label)
                            <option value="{{ $value }}" @selected(old('level', $plan->level) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('level')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    @if ($scheduleLocked)
                        <div class="mb-3">
                            <label for="duration_weeks_display" class="form-label">Số tuần</label>
                            <input id="duration_weeks_display" type="number" class="form-control" value="{{ $plan->duration_weeks }}" readonly>
                            <input type="hidden" name="duration_weeks" value="{{ $plan->duration_weeks }}">
                        </div>
                    @else
                        <x-form-field name="duration_weeks" label="Số tuần" type="number" :value="$plan->duration_weeks" min="1" max="255" step="1" required />
                    @endif
                </div>
            </div>

            <div class="mb-3">
                @if ($scheduleLocked)
                    <p class="form-label mb-1">Loại giáo án</p>
                    <p class="mb-0">{{ $plan->is_premium ? 'Premium' : 'Miễn phí' }}</p>
                @else
                    <label for="is_premium" class="form-label">Loại giáo án</label>
                    <select id="is_premium" name="is_premium" class="form-select">
                        <option value="0" @selected((int) old('is_premium', $plan->is_premium) === 0)>
                            Miễn phí
                        </option>
                        <option value="1" @selected((int) old('is_premium', $plan->is_premium) === 1)>
                            Premium
                        </option>
                    </select>
                @endif

                @error('is_premium')
                    <div class="text-danger small">{{ $message }}</div>
                @enderror
            </div>

            @if ($plan->cover_image)
                <p class="mb-2">Ảnh bìa hiện tại</p>
                <img src="{{ asset('storage/' . $plan->cover_image) }}" alt="Ảnh bìa giáo án" width="150" class="rounded mb-3">
            @endif

            <x-form-field name="cover_image" label="Ảnh bìa" type="file" accept=".jpg,.jpeg,.png,.webp" hint="JPG, PNG hoặc WebP, tối đa 2 MB." />

            <h2 class="h5 mt-4">Lịch tập</h2>

            @error('days')
                <p class="text-danger small">{{ $message }}</p>
            @enderror

            @foreach ($errors->get('days.*') as $messages)
                @foreach ($messages as $message)
                    <p class="text-danger small">{{ $message }}</p>
                @endforeach
            @endforeach

            @if ($scheduleLocked)
                <p class="alert alert-info">Giáo án đã có học viên. Bạn có thể xem lịch tập đã lưu và sửa thông tin giới thiệu.</p>
            @endif

            <fieldset @disabled($scheduleLocked)>
                @if ($exercises->isEmpty())
                    <p class="text-muted">Cần có bài tập đang hiển thị trong thư viện để tạo lịch tập.</p>
                @else
                    <div id="workout-plan-editor" data-initial-days="{{ json_encode($scheduleLocked ? $initialDays : old('days', $initialDays), JSON_INVALID_UTF8_SUBSTITUTE) }}">
                        <div data-plan-days></div>
                        <button type="button" class="btn btn-sm btn-ft-outline mb-3" data-add-day>Thêm buổi</button>

                        <template data-day-template>
                            <section class="border rounded p-3 mb-3" data-plan-day>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h3 class="h6 mb-0" data-day-label></h3>
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-remove-day>Bỏ buổi</button>
                                </div>

                                <div data-plan-items></div>
                                <button type="button" class="btn btn-sm btn-ft-outline" data-add-item>Thêm bài tập</button>
                            </section>
                        </template>

                        <template data-item-template>
                            <div class="row g-2 align-items-end mb-2" data-plan-item>
                                <label class="col-12 col-lg">
                                    <span class="form-label">Bài tập</span>
                                    <select class="form-select" data-field="exercise_id" required>
                                        <option value="">Chọn bài tập</option>
                                        @foreach ($exercises as $exercise)
                                            <option value="{{ $exercise->id }}">{{ $exercise->name }}</option>
                                        @endforeach
                                    </select>
                                </label>

                                @foreach (['sets' => 'Số hiệp', 'reps' => 'Số lần', 'duration_minutes' => 'Số phút'] as $field => $label)
                                    <label class="col-4 col-lg-2">
                                        <span class="form-label">{{ $label }}</span>
                                        <input type="number" class="form-control" data-field="{{ $field }}" min="1" step="1">
                                    </label>
                                @endforeach

                                <div class="col-auto">
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-remove-item>Bỏ bài</button>
                                </div>
                            </div>
                        </template>
                    </div>
                @endif
            </fieldset>

            <button type="submit" class="btn btn-ft-primary" @disabled($exercises->isEmpty() && ! $scheduleLocked)>{{ $editing ? 'Lưu thay đổi' : 'Lưu giáo án' }}</button>
            <a href="{{ route('coach.workout-plans.index') }}" class="btn btn-ft-outline">Quay lại</a>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/workout-plan-editor.js') }}" defer></script>
@endpush