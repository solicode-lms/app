<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgBlog\Controllers\TagController;

// Routes de gestion de l'entité Tag (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgBlog')->group(function () {
        Route::get('tags/{id}/field/{field}/meta', [TagController::class, 'fieldMeta'])
            ->name('tags.field.meta');
        Route::patch('tags/{id}/inline', [TagController::class, 'patchInline'])
            ->name('tags.patchInline');

        Route::get('tags/getData', [TagController::class, 'getData'])
            ->name('tags.getData');

        Route::post('tags/bulk-delete', [TagController::class, 'bulkDelete'])
            ->name('tags.bulkDelete');
        Route::post('tags/bulk-update', [TagController::class, 'bulkUpdate'])
            ->name('tags.bulkUpdate');
        Route::post('tags/data-calcul', [TagController::class, 'dataCalcul'])
            ->name('tags.dataCalcul');
        Route::post('tags/update-attributes', [TagController::class, 'updateAttributes'])
            ->name('tags.updateAttributes');

        Route::resource('tags', TagController::class)
            ->parameters(['tags' => 'tag']);

        Route::prefix('data')->group(function () {
            Route::post('tags/import', [TagController::class, 'import'])
                ->name('tags.import');
            Route::get('tags/export/{format}', [TagController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('tags.export');
        });
    });
});
