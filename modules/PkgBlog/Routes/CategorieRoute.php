<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgBlog\Controllers\CategorieController;

// Routes de gestion de l'entité Categorie (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgBlog')->group(function () {
        Route::get('categories/{id}/field/{field}/meta', [CategorieController::class, 'fieldMeta'])
            ->name('categories.field.meta');
        Route::patch('categories/{id}/inline', [CategorieController::class, 'patchInline'])
            ->name('categories.patchInline');

        Route::get('categories/getData', [CategorieController::class, 'getData'])
            ->name('categories.getData');

        Route::post('categories/bulk-delete', [CategorieController::class, 'bulkDelete'])
            ->name('categories.bulkDelete');
        Route::post('categories/bulk-update', [CategorieController::class, 'bulkUpdate'])
            ->name('categories.bulkUpdate');
        Route::post('categories/data-calcul', [CategorieController::class, 'dataCalcul'])
            ->name('categories.dataCalcul');
        Route::post('categories/update-attributes', [CategorieController::class, 'updateAttributes'])
            ->name('categories.updateAttributes');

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
