@extends('layouts.app')

@section('title', 'Giáo án tập luyện')
@section('page_title', 'Giáo án tập luyện')

@section('content')
    <form method="GET" action="{{ route('workout.plans.index') }}"
          class="row g-2 align-items-end mb-4">
        <div class="col-sm-auto">
            <label for="level" class="form-label">Trình độ</label>

            <select id="level" name="level" class="form-select">
                <option value="">Tất cả trình độ</option>

                @foreach ($levels as $value => $label)
                    <option value="{{ $value }}" @selected($level === $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-sm-auto">
            <button type="submit" class="btn btn-ft-primary">Lọc</button>
        </div>
    </form>

    <div class="row g-3">
        @forelse ($plans as $plan)
            <div class="col-md-6 col-xl-4">
                <article class="card h-100 border-0 shadow-sm">
                    <img src="{{ $plan->cover_image
                        ? asset('storage/' . $plan->cover_image)
                        : asset('images/placeholder-wellness.svg') }}"
                         alt=""
                         class="card-img-top object-fit-cover"
                         height="160"
                         loading="lazy">

                    <div class="card-body">
                        <h2 class="h5">{{ $plan->name }}</h2>

                        <p class="text-muted mb-2">
                            {{ $plan->coach?->name ?? 'Huấn luyện viên' }}
                            · {{ $levels[$plan->level] ?? $plan->level }}
                        </p>

                        <p class="mb-2">
                            {{ $plan->duration_weeks }} tuần
                            · {{ $plan->days_count }} buổi
                        </p>

                        <p class="small mb-3">
                            {{ $plan->is_premium ? 'Premium' : 'Miễn phí' }}
                        </p>

                        @if ($plan->is_premium && !$hasPremium)
                            <a href="{{ route('membership.index') }}"
                               class="btn btn-sm btn-ft-outline stretched-link">
                                Xem gói hội viên
                            </a>
                        @else
                            <a href="{{ route('workout.plans.show', $plan) }}"
                               class="btn btn-sm btn-ft-outline stretched-link">
                                Xem chi tiết
                            </a>
                        @endif
                    </div>
                </article>
            </div>
        @empty
            <div class="col">
                <p class="text-muted">Chưa có giáo án phù hợp.</p>
            </div>
        @endforelse
    </div>

    <x-pagination :paginator="$plans" item-label="giáo án" />
@endsection