@extends('layouts.app')

@section('title', 'Kiến thức sức khỏe – FitTrack')
@section('page_title', 'Kiến thức sức khỏe')

@section('content')
<div class="container py-4">
    @guest <h1 class="h3 mb-3">Kiến thức sức khỏe</h1> @endguest
    <form class="row g-2 mb-4" method="get" action="{{ route('articles.index') }}">
        <div class="col-md">
            <label for="article-search" class="form-label">Tìm bài viết</label>
            <input id="article-search" class="form-control" type="search" name="q" maxlength="100" value="{{ $filters['q'] ?? '' }}">
        </div>
        <div class="col-md">
            <label for="article-category" class="form-label">Chuyên mục</label>
            <select id="article-category" class="form-select" name="category">
                <option value="">Tất cả</option>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ $category }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-auto align-self-end">
            <button class="btn btn-ft-primary" type="submit">Lọc bài viết</button>
        </div>
    </form>
    <div class="row g-3">
        @forelse ($articles as $article)
            <div class="col-md-6 col-xl-4">
                <article class="ft-card overflow-hidden h-100">
                    @if ($article->thumbnail)
                        <img class="w-100 object-fit-cover" style="height: 180px" src="{{ asset('storage/'.$article->thumbnail) }}" alt="">
                    @endif
                    <div class="p-3">
                        <p class="small text-muted mb-1">{{ $article->category }}</p>
                        <h2 class="h5"><a href="{{ route('articles.show', ['article' => $article->slug]) }}">{{ $article->title }}</a></h2>
                        @if ($article->summary) <p class="mb-0">{{ $article->summary }}</p> @endif
                    </div>
                </article>
            </div>
        @empty
            <p>Chưa tìm thấy bài viết phù hợp.</p>
        @endforelse
    </div>
    <x-pagination :paginator="$articles" item-label="bài viết" />
</div>
@endsection
