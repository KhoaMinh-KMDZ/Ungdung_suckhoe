@extends('layouts.'.$area)

@section('title', ($article->exists ? 'Sửa bài viết' : 'Viết bài').' – FitTrack')
@section('page_title', $article->exists ? 'Sửa bài viết' : 'Viết bài')

@section('content')
<form class="ft-card p-4" method="post" enctype="multipart/form-data"
      action="{{ $article->exists ? route($area.'.articles.update', $article) : route($area.'.articles.store') }}">
    @csrf
    @if ($article->exists) @method('PUT') @endif
    <x-form-field name="title" label="Tiêu đề" :value="$article->title" maxlength="200" :required="true" />
    <x-form-field name="category" label="Chuyên mục" :value="$article->category" maxlength="50" :required="true" />
    <x-form-field name="summary" label="Tóm tắt" :value="$article->summary" maxlength="300" />
    <div class="mb-3">
        <label class="form-label" for="article-content">Nội dung</label>
        <textarea id="article-content" name="content" class="form-control @error('content') is-invalid @enderror"
                  rows="8" maxlength="15000" required>{{ old('content', $article->content) }}</textarea>
        @error('content') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <x-form-field name="thumbnail" label="Ảnh đại diện" type="file" accept=".jpg,.jpeg,.png,.webp" hint="JPG, PNG hoặc WebP, tối đa 2 MB." />
    <div class="form-check mb-3">
        <input type="hidden" name="is_published" value="0">
        <input class="form-check-input" id="article-published" type="checkbox" name="is_published" value="1"
               @checked(old('is_published', $article->is_published ?? false))>
        <label class="form-check-label" for="article-published">Công khai bài viết</label>
        @error('is_published') <div class="text-danger small">{{ $message }}</div> @enderror
    </div>
    <button type="submit" class="btn btn-ft-primary">Lưu bài viết</button>
    <a class="btn btn-ft-outline" href="{{ route($area.'.articles.index') }}">Quay lại</a>
</form>
@endsection
