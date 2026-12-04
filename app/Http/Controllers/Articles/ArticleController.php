<?php

namespace App\Http\Controllers\Articles;

use App\Http\Controllers\Controller;
use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:50'],
        ]);

        $published = Article::query()->where('is_published', true);
        $categories = (clone $published)->orderBy('category')->distinct()->pluck('category');
        $articles = $published
            ->when($filters['q'] ?? null, fn ($query, $search) => $query->where(function ($query) use ($search): void {
                $query->whereLike('title', '%'.$search.'%')->orWhereLike('summary', '%'.$search.'%');
            }))
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('articles.index', compact('articles', 'categories', 'filters'));
    }

    public function show(Article $article): View
    {
        abort_unless($article->is_published, 404);

        return view('articles.show', ['article' => $article->load('author:id,name')]);
    }
}
