<?php
// Ce fichier est maintenu par ESSARRAJ Fouad



use Illuminate\Support\Facades\Route;
use Modules\PkgBlog\Controllers\TagController;

// routes for tag management
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgBlog')->group(function () {

        // Edition inline
        Route::get('tags/{id}/field/{field}/meta', [TagController::class, 'fieldMeta'])
            ->name('tags.field.meta');
        Route::patch('tags/{id}/inline', [TagController::class, 'patchInline'])
            ->name('tags.patchInline');

        Route::get('tags/getData', [TagController::class, 'getData'])->name('tags.getData');
        // ✅ Route JSON
        Route::get('tags/json/{id}', [TagController::class, 'getTag'])
            ->name('tags.getById');
        // bulk - edit and delete
        Route::post('tags/bulk-delete', [TagController::class, 'bulkDelete'])
        ->name('tags.bulkDelete');
        Route::get('tags/bulk-edit', [TagController::class, 'bulkEditForm'])
        ->name('tags.bulkEdit');
        Route::post('tags/bulk-update', [TagController::class, 'bulkUpdate'])
        ->name('tags.bulkUpdate');

        Route::resource('tags', TagController::class)
            ->parameters(['tags' => 'tag']);
        // Routes supplémentaires avec préfixe
        Route::prefix('data')->group(function () {
            Route::post('tags/import', [TagController::class, 'import'])->name('tags.import');
            Route::get('tags/export/{format}', [TagController::class, 'export'])
            ->where('format', 'csv|xlsx')
            ->name('tags.export');

        });

        Route::post('tags/data-calcul', [TagController::class, 'dataCalcul'])->name('tags.dataCalcul');
        Route::post('tags/update-attributes', [TagController::class, 'updateAttributes'])->name('tags.updateAttributes');

    

    });
});
