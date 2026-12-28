<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgGapp\Controllers\GappMixinController;

// Routes de gestion de l'entité GappMixin (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgGapp')->group(function () {
        Route::get('gappMixins/{id}/field/{field}/meta', [GappMixinController::class, 'fieldMeta'])
            ->name('gappMixins.field.meta');
        Route::patch('gappMixins/{id}/inline', [GappMixinController::class, 'patchInline'])
            ->name('gappMixins.patchInline');

        Route::get('gappMixins/getData', [GappMixinController::class, 'getData'])
            ->name('gappMixins.getData');

        Route::post('gappMixins/bulk-delete', [GappMixinController::class, 'bulkDelete'])
            ->name('gappMixins.bulkDelete');
        Route::post('gappMixins/bulk-update', [GappMixinController::class, 'bulkUpdate'])
            ->name('gappMixins.bulkUpdate');
        Route::post('gappMixins/data-calcul', [GappMixinController::class, 'dataCalcul'])
            ->name('gappMixins.dataCalcul');
        Route::post('gappMixins/update-attributes', [GappMixinController::class, 'updateAttributes'])
            ->name('gappMixins.updateAttributes');

        Route::resource('gappMixins', GappMixinController::class)
            ->parameters(['gappMixins' => 'gappMixin']);

        Route::prefix('data')->group(function () {
            Route::post('gappMixins/import', [GappMixinController::class, 'import'])
                ->name('gappMixins.import');
            Route::get('gappMixins/export/{format}', [GappMixinController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('gappMixins.export');
        });
    });
});
