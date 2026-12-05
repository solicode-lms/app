<?php
// Gapp v3

use Illuminate\Support\Facades\Route;
use Modules\PkgBlog\Controllers\CategorieController;

// Routes de gestion de l'entité Categorie (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgBlog')->group(function () {
        Route::get('categories/getData', [CategorieController::class, 'getData'])
            ->name('categories.getData');

        Route::post('categories/bulk-delete', [CategorieController::class, 'bulkDelete'])
            ->name('categories.bulkDelete');
        Route::post('categories/bulk-update', [CategorieController::class, 'bulkUpdate'])
            ->name('categories.bulkUpdate');

        Route::resource('categories', CategorieController::class)
            ->parameters(['categories' => 'categorie']);

        Route::prefix('data')->group(function () {
            Route::post('categories/import', [CategorieController::class, 'import'])
                ->name('categories.import');
            Route::get('categories/export/{format}', [CategorieController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('categories.export');
        });
    });
});
