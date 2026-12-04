<?php
// Ce fichier est maintenu par ESSARRAJ Fouad



use Illuminate\Support\Facades\Route;
use Modules\PkgBlog\Controllers\ArticleController;

// routes for article management
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgBlog')->group(function () {

        // Edition inline
        Route::get('articles/{id}/field/{field}/meta', [ArticleController::class, 'fieldMeta'])
            ->name('articles.field.meta');
        Route::patch('articles/{id}/inline', [ArticleController::class, 'patchInline'])
            ->name('articles.patchInline');

        Route::get('articles/getData', [ArticleController::class, 'getData'])->name('articles.getData');
        // ✅ Route JSON
        Route::get('articles/json/{id}', [ArticleController::class, 'getArticle'])
            ->name('articles.getById');
        // bulk - edit and delete
        Route::post('articles/bulk-delete', [ArticleController::class, 'bulkDelete'])
        ->name('articles.bulkDelete');
        Route::get('articles/bulk-edit', [ArticleController::class, 'bulkEditForm'])
        ->name('articles.bulkEdit');
        Route::post('articles/bulk-update', [ArticleController::class, 'bulkUpdate'])
        ->name('articles.bulkUpdate');

        Route::resource('articles', ArticleController::class)
            ->parameters(['articles' => 'article']);
        // Routes supplémentaires avec préfixe
        Route::prefix('data')->group(function () {
            Route::post('articles/import', [ArticleController::class, 'import'])->name('articles.import');
            Route::get('articles/export/{format}', [ArticleController::class, 'export'])
            ->where('format', 'csv|xlsx')
            ->name('articles.export');

        });

        Route::post('articles/data-calcul', [ArticleController::class, 'dataCalcul'])->name('articles.dataCalcul');
        Route::post('articles/update-attributes', [ArticleController::class, 'updateAttributes'])->name('articles.updateAttributes');

    

    });
});
