@props([
    'href' => null,
    'subtitle' => null,
])

@php
    $url = $href ?? (\Illuminate\Support\Facades\Route::has('home') ? route('home') : url('/'));
@endphp

<a href="{{ $url }}" {{ $attributes->merge(['class' => 'ft-brand']) }}>
    <span class="ft-brand-mark" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
            <path d="M4 13h3.2l2.3-5.2 3.4 9.4 2.5-6.2H20" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </span>
    <span class="d-flex flex-column lh-sm">
        <span class="fs-5 fw-bold">FitTrack</span>
        @if ($subtitle)
            <span class="text-muted fw-normal" style="font-size: 0.72rem;">{{ $subtitle }}</span>
        @endif
    </span>
</a>
