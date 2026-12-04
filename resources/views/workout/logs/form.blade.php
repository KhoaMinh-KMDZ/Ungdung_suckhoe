@extends('layouts.app')

@php($editing = $workoutLog->exists)

@section('title', $editing ? 'Sửa buổi tập' : 'Ghi buổi tập')
@section('page_title', $editing ? 'Sửa buổi tập' : 'Ghi buổi tập')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST" action="{{ $editing ? route('workout.logs.update', $workoutLog) : route('workout.logs.store') }}">
            @csrf

            @if (!empty($returnTo))
                <input type="hidden" name="return_to" value="{{ $returnTo }}">
            @endif

            @if ($editing)
                @method('PUT')
            @endif

            <div class="mb-3">
                <label for="exercise_id" class="form-label">Bài tập</label>
                <select id="exercise_id" name="exercise_id" class="form-select" required>
                    <option value="">Chọn bài tập</option>
                    @foreach ($exercises as $exercise)
                        <option value="{{ $exercise->id }}" @selected(old('exercise_id', $workoutLog->exercise_id) == $exercise->id)>{{ $exercise->name }}</option>
                    @endforeach
                </select>
                @error('exercise_id')
                    <div class="text-danger small">{{ $message }}</div>
                @enderror
            </div>

            <x-form-field name="log_date" label="Ngày tập" type="date" :value="$workoutLog->log_date->toDateString()" required />

            <div class="row">
                <div class="col-md-4">
                    <x-form-field name="duration_minutes" label="Số phút tập" type="number" :value="$workoutLog->duration_minutes" min="1" step="1" required />
                </div>
                <div class="col-md-4">
                    <x-form-field name="sets" label="Số hiệp" type="number" :value="$workoutLog->sets" min="1" step="1" />
                </div>
                <div class="col-md-4">
                    <x-form-field name="reps" label="Số lần mỗi hiệp" type="number" :value="$workoutLog->reps" min="1" step="1" />
                </div>
            </div>

            <x-form-field name="note" label="Ghi chú" :value="$workoutLog->note" maxlength="255" />

            @if ($exercises->isEmpty())
                <p class="text-muted">Chưa có bài tập đang hiển thị để ghi nhật ký.</p>
            @endif

            <button type="submit" class="btn btn-ft-primary" @disabled($exercises->isEmpty())>{{ $editing ? 'Lưu thay đổi' : 'Lưu buổi tập' }}</button>
            <a href="{{ $backUrl ?? route('workout.logs.index', ['date' => $workoutLog->log_date->toDateString()]) }}" class="btn btn-ft-outline">Quay lại</a>
        </form>
    </div>
</div>
@endsection