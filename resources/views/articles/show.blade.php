@extends('layouts.app')

@section('title', $article->title.' – FitTrack')
@section('page_title', 'Kiến thức sức khỏe')

@section('content')
<div class="container py-4">
    <a class="d-inline-block mb-3" href="{{ route('articles.index') }}">Về thư viện bài viết</a>
    <article class="ft-card p-4 mx-auto" style="max-width: 820px">
        <p class="small text-muted mb-1">{{ $article->category }} · {{ $article->author->name }}</p>
        <h1 class="h2">{{ $article->title }}</h1>
        @if ($article->summary) <p class="lead">{{ $article->summary }}</p> @endif
        @if ($article->thumbnail)
            <img class="img-fluid rounded mb-3" src="{{ asset('storage/'.$article->thumbnail) }}" alt="">
        @endif
        <div class="ft-text-wrap" style="white-space: pre-wrap">{{ $article->content }}</div>
    </article>
</div>
@endsection
