<?php

namespace App\Http\Controllers\Articles;

use App\Http\Controllers\Controller;
use App\Http\Requests\Articles\SaveArticleRequest;
use App\Models\Article;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class ManageArticleController extends Controller
{
    public function index(Request $request): View
    {
        $area = $this->area($request);
        $articles = Article::query()
            ->with('author:id,name')
            ->when($area === 'coach', fn ($query) => $query->where('author_id', $request->user()->id))
            ->latest('id')
            ->paginate(12);

        return view('articles.manage.index', compact('area', 'articles'));
    }

    public function create(Request $request): View
    {
        return $this->form($request, new Article);
    }

    public function store(SaveArticleRequest $request): RedirectResponse
    {
        $article = new Article([
            'author_id' => $request->user()->id,
            'slug' => Str::slug(Str::limit($request->validated('title'), 180, '')).'-'.Str::lower(Str::ulid()),
        ]);

        return $this->save($request, $article);
    }

    public function edit(Request $request, Article $article): View
    {
        Gate::authorize('update', $article);

        return $this->form($request, $article);
    }

    public function update(SaveArticleRequest $request, Article $article): RedirectResponse
    {
        return $this->save($request, $article);
    }

    private function form(Request $request, Article $article): View
    {
        return view('articles.manage.form', ['area' => $this->area($request), 'article' => $article]);
    }

    private function save(SaveArticleRequest $request, Article $article): RedirectResponse
    {
        $oldThumbnail = $article->thumbnail;
        $data = $request->safe()->except('thumbnail');
        $thumbnail = $request->file('thumbnail')?->store('articles', 'public');

        if ($thumbnail === false) {
            throw ValidationException::withMessages(['thumbnail' => 'Không thể lưu ảnh đại diện bài viết.']);
        }

        if ($thumbnail !== null) {
            $data['thumbnail'] = $thumbnail;
        }

        try {
            $article->fill($data)->save();
        } catch (Throwable $exception) {
            if ($thumbnail !== null) {
                Storage::disk('public')->delete($thumbnail);
            }

            throw $exception;
        }

        if ($thumbnail !== null && str_starts_with($oldThumbnail ?? '', 'articles/')) {
            Storage::disk('public')->delete($oldThumbnail);
        }

        return redirect()->route($this->area($request).'.articles.index')->with('success', 'Đã lưu bài viết.');
    }

    private function area(Request $request): string
    {
        return $request->routeIs('admin.*') ? 'admin' : 'coach';
    }
}
