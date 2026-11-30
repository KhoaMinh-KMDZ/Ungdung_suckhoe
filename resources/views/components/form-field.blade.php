@props([
    'name',
    'label',
    'id' => null,
    'type' => 'text',
    'value' => null,
    'unit' => null,
    'hint' => null,
    'required' => false,
    'placeholder' => '',
    'autocomplete' => null,
    'keepOld' => true,
])

@php
    $inputId = $id ?? str_replace(['[', ']'], '_', $name);
    $resolvedValue = $type === 'password' ? '' : ($keepOld ? old($name, $value) : $value);
    $resolvedValue = is_scalar($resolvedValue) ? $resolvedValue : '';
    $hasError = $errors->has($name);
    $errorId = $inputId . '_error';
    $hintId = $inputId . '_hint';
    $describedBy = trim(($hasError ? $errorId : '') . ' ' . ($hint ? $hintId : ''));
@endphp

<div class="mb-3">
    <label for="{{ $inputId }}" class="form-label fw-semibold small mb-1">
        {{ $label }}
        @if ($required)
            <span class="text-danger" aria-hidden="true">*</span>
        @endif
    </label>

    @if ($type === 'password')
        <div class="input-group">
            <input
                type="password"
                id="{{ $inputId }}"
                name="{{ $name }}"
                placeholder="{{ $placeholder }}"
                @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif
                @if($required) required @endif
                @if($hasError) aria-invalid="true" @endif
                @if($describedBy) aria-describedby="{{ $describedBy }}" @endif
                {{ $attributes->merge(['class' => 'form-control' . ($hasError ? ' is-invalid' : '')]) }}
            >
            <button type="button"
                    class="btn btn-ft-outline border-start-0"
                    data-toggle-password="{{ $inputId }}"
                    aria-label="Hiện mật khẩu"
                    aria-pressed="false">
                <i class="bi bi-eye" aria-hidden="true"></i>
            </button>
        </div>
    @elseif ($unit)
        <div class="input-group">
            <input
                type="{{ $type }}"
                id="{{ $inputId }}"
                name="{{ $name }}"
                value="{{ $resolvedValue }}"
                placeholder="{{ $placeholder }}"
                @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif
                @if($required) required @endif
                @if($hasError) aria-invalid="true" @endif
                @if($describedBy) aria-describedby="{{ $describedBy }}" @endif
                {{ $attributes->merge(['class' => 'form-control ft-num' . ($hasError ? ' is-invalid' : '')]) }}
            >
            <span class="input-group-text bg-light text-muted small fw-semibold">{{ $unit }}</span>
        </div>
    @else
        <input
            type="{{ $type }}"
            id="{{ $inputId }}"
            name="{{ $name }}"
            value="{{ $resolvedValue }}"
            placeholder="{{ $placeholder }}"
            @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif
            @if($required) required @endif
            @if($hasError) aria-invalid="true" @endif
            @if($describedBy) aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->merge(['class' => 'form-control' . ($hasError ? ' is-invalid' : '')]) }}
        >
    @endif

    @if ($hasError)
        <div id="{{ $errorId }}" class="invalid-feedback d-block small mt-1" role="alert">
            <i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>{{ $errors->first($name) }}
        </div>
    @endif

    @if ($hint)
        <div id="{{ $hintId }}" class="form-text small text-muted">{{ $hint }}</div>
    @endif
</div>
