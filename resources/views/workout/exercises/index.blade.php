@extends('layouts.app')

@section('title', 'Thư viện bài tập')
@section('page_title', 'Thư viện bài tập')

@section('content')
<div class="container py-4">
    @guest
        <h1 class="h3 mb-3">Thư viện bài tập</h1>
    @endguest

    @include('workout.exercises.filters', ['filterUrl' => route('workout.exercises.index')])

    <div class="row g-3">
        @forelse ($exercises as $exercise)
            <div class="col-md-6 col-xl-4">
                <article class="card h-100 border-0 shadow-sm">
                    <img src="{{ $exercise->image ? asset('storage/' . $exercise->image) : asset('images/placeholder-wellness.svg') }}" alt="" class="card-img-top" style="height: 160px; object-fit: cover;" loading="lazy">

                    <div class="card-body">
                        <h2 class="h5">{{ $exercise->name }}</h2>
                        <p class="text-muted mb-2">{{ $exercise->muscleGroup->name }} · {{ $difficulties[$exercise->difficulty] }}</p>
                        <p class="mb-2">{{ number_format((float) $exercise->calories_per_min, 2, ',', '.') }} kcal/phút (ước tính)</p>

                        @if ($exercise->equipment)
                            <p class="mb-2">Dụng cụ: {{ $exercise->equipment }}</p>
                        @endif

                        @if ($exercise->instructions)
                            <details class="mb-2">
                                <summary>Hướng dẫn tập</summary>
                                <p class="mt-2 mb-0">{{ $exercise->instructions }}</p>
                            </details>
                        @endif

                        @if ($exercise->video_url && in_array(strtolower((string) parse_url($exercise->video_url, PHP_URL_SCHEME)), ['http', 'https'], true))
                            <a href="{{ $exercise->video_url }}" class="btn btn-sm btn-ft-outline" target="_blank" rel="noopener noreferrer">Xem video</a>
                        @endif
                    </div>
                </article>
            </div>
        @empty
            <div class="col">
                <p class="text-muted">Không tìm thấy bài tập phù hợp.</p>
            </div>
        @endforelse
    </div>

    <x-pagination :paginator="$exercises" item-label="bài tập" />
</div>
@endsection