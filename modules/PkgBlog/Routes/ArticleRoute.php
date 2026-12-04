<?php
// Gapp v3

use Illuminate\Support\Facades\Route;
use Modules\PkgBlog\Controllers\ArticleController;

// Routes de gestion de l'entité Article (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgBlog')->group(function () {
        Route::get('articles/getData', [ArticleController::class, 'getData'])
            ->name('articles.getData');

        Route::post('articles/bulk-delete', [ArticleController::class, 'bulkDelete'])
            ->name('articles.bulkDelete');
        Route::post('articles/bulk-update', [ArticleController::class, 'bulkUpdate'])
            ->name('articles.bulkUpdate');

        Route::resource('articles', ArticleController::class)
            ->parameters(['articles' => 'article']);

        Route::prefix('data')->group(function () {
            Route::post('articles/import', [ArticleController::class, 'import'])
                ->name('articles.import');
            Route::get('articles/export/{format}', [ArticleController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('articles.export');
        });
    });
});
