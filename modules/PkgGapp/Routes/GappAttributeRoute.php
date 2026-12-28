<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgGapp\Controllers\GappAttributeController;

// Routes de gestion de l'entité GappAttribute (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgGapp')->group(function () {
        Route::get('gappAttributes/{id}/field/{field}/meta', [GappAttributeController::class, 'fieldMeta'])
            ->name('gappAttributes.field.meta');
        Route::patch('gappAttributes/{id}/inline', [GappAttributeController::class, 'patchInline'])
            ->name('gappAttributes.patchInline');

        Route::get('gappAttributes/getData', [GappAttributeController::class, 'getData'])
            ->name('gappAttributes.getData');

        Route::post('gappAttributes/bulk-delete', [GappAttributeController::class, 'bulkDelete'])
            ->name('gappAttributes.bulkDelete');
        Route::post('gappAttributes/bulk-update', [GappAttributeController::class, 'bulkUpdate'])
            ->name('gappAttributes.bulkUpdate');
        Route::post('gappAttributes/data-calcul', [GappAttributeController::class, 'dataCalcul'])
            ->name('gappAttributes.dataCalcul');
        Route::post('gappAttributes/update-attributes', [GappAttributeController::class, 'updateAttributes'])
            ->name('gappAttributes.updateAttributes');

        Route::resource('gappAttributes', GappAttributeController::class)
            ->parameters(['gappAttributes' => 'gappAttribute']);

        Route::prefix('data')->group(function () {
            Route::post('gappAttributes/import', [GappAttributeController::class, 'import'])
                ->name('gappAttributes.import');
            Route::get('gappAttributes/export/{format}', [GappAttributeController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('gappAttributes.export');
        });
    });
});
