<?php
// Ce fichier est maintenu par ESSARRAJ Fouad



use Illuminate\Support\Facades\Route;
use Modules\PkgBlog\Controllers\CategorieController;

// routes for categorie management
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgBlog')->group(function () {

        // Edition inline
        Route::get('categories/{id}/field/{field}/meta', [CategorieController::class, 'fieldMeta'])
            ->name('categories.field.meta');
        Route::patch('categories/{id}/inline', [CategorieController::class, 'patchInline'])
            ->name('categories.patchInline');

        Route::get('categories/getData', [CategorieController::class, 'getData'])->name('categories.getData');
        // ✅ Route JSON
        Route::get('categories/json/{id}', [CategorieController::class, 'getCategorie'])
            ->name('categories.getById');
        // bulk - edit and delete
        Route::post('categories/bulk-delete', [CategorieController::class, 'bulkDelete'])
        ->name('categories.bulkDelete');
        Route::get('categories/bulk-edit', [CategorieController::class, 'bulkEditForm'])
        ->name('categories.bulkEdit');
        Route::post('categories/bulk-update', [CategorieController::class, 'bulkUpdate'])
        ->name('categories.bulkUpdate');

        Route::resource('categories', CategorieController::class)
            ->parameters(['categories' => 'categorie']);
        // Routes supplémentaires avec préfixe
        Route::prefix('data')->group(function () {
            Route::post('categories/import', [CategorieController::class, 'import'])->name('categories.import');
            Route::get('categories/export/{format}', [CategorieController::class, 'export'])
            ->where('format', 'csv|xlsx')
            ->name('categories.export');

        });

        Route::post('categories/data-calcul', [CategorieController::class, 'dataCalcul'])->name('categories.dataCalcul');
        Route::post('categories/update-attributes', [CategorieController::class, 'updateAttributes'])->name('categories.updateAttributes');

    

    });
});
