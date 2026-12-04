<?php

use App\Http\Controllers\Articles\ArticleController;
use App\Http\Controllers\Articles\ManageArticleController;
use Illuminate\Support\Facades\Route;

Route::get('/articles', [ArticleController::class, 'index'])->name('articles.index');
Route::get('/articles/{article:slug}', [ArticleController::class, 'show'])->name('articles.show');

foreach (['admin', 'coach'] as $area) {
    Route::prefix($area)->name($area.'.')->middleware(['auth', 'role:'.$area])->group(function (): void {
        Route::resource('articles', ManageArticleController::class)
            ->only(['index', 'create', 'store', 'edit', 'update']);
    });
}
