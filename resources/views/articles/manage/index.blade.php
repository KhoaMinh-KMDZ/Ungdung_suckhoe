@extends('layouts.'.$area)

@section('title', 'Quản lý bài viết – FitTrack')
@section('page_title', 'Quản lý bài viết')

@section('content')
<div class="ft-card p-3">
    <a class="btn btn-ft-primary mb-3" href="{{ route($area.'.articles.create') }}">Viết bài</a>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Tiêu đề</th><th>Chuyên mục</th><th>Tác giả</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
            <tbody>
                @forelse ($articles as $article)
                    <tr>
                        <td>{{ $article->title }}</td>
                        <td>{{ $article->category }}</td>
                        <td>{{ $article->author->name }}</td>
                        <td>{{ $article->is_published ? 'Đã công khai' : 'Bản nháp' }}</td>
                        <td><a href="{{ route($area.'.articles.edit', $article) }}">Sửa</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5">Chưa có bài viết.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-pagination :paginator="$articles" item-label="bài viết" />
</div>
@endsection
